<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Contracts\Clock;
use App\Reminder\BookingReminderLookup;
use App\Reminder\BookingReminderService;
use App\Reminder\ReminderBooking;
use App\Reminder\ReminderSender;
use DateTimeImmutable;
use DateTimeZone;
use LogicException;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Support\FrozenClock;

final class BookingReminderServiceTest extends TestCase
{
    private const NOW = '2027-01-20 12:00:00';
    private const MISSING_BOOKING_ID = 9999;
    private Clock $clock;

    #[Override]
    protected function setUp(): void
    {
        $this->clock = new FrozenClock($this->utc(self::NOW));
    }

    private function utc(string $dateTime): DateTimeImmutable
    {
        return new DateTimeImmutable($dateTime, new DateTimeZone('UTC'));
    }

    // Podrazumevana rezervacija MORA biti u okviru 24h pre dolaska.
    private function booking(
    int $id = 42,
    string $email = 'guest@example.com',
    string $status = 'confirmed',
    ?DateTimeImmutable $checkInAt = null,
    ): ReminderBooking {
        return new ReminderBooking(
            $id,
            $email,
            $status,
            $checkInAt ?? $this->utc('2027-01-20 20:00:00'),
        );
    }

    private function lookupReturning(?ReminderBooking $booking): BookingReminderLookup
    {
        $lookup = $this->createStub(BookingReminderLookup::class);

        $map = $booking === null ? [] : [[$booking->id, $booking]];

        $lookup->method('findById')->willReturnMap($map);

        return $lookup;
    }
    #[DataProvider('bookingIdentities')]
    public function testSendsReminderToCorrectBooking(int $id, string $email): void
    {
        $booking = $this->booking(id: $id, email: $email);
        $lookup = $this->lookupReturning($booking);

        $sender = $this->createMock(ReminderSender::class);
        $sender->expects(self::once())->method('send')->with($email, $id);

        $service = new BookingReminderService($lookup, $this->clock, $sender);

        self::assertTrue($service->send($id));
    }

    public static function bookingIdentities(): iterable
    {
        return [
            'first booking' => [101, 'first@example.com'],
            'second booking' => [202, 'second@example.com'],
        ];
    }

    #[DataProvider('reminderCases')] 
    public function testAcceptsReminderSending(string $dateTime): void
    {
        $checkInAt = $this->utc($dateTime);
        $booking = $this->booking(checkInAt: $checkInAt);
        $lookup = $this->lookupReturning($booking);

        $sender = $this->createMock(ReminderSender::class);
        $sender->expects(self::once())->method('send')->with($booking->email, $booking->id);

        $service = new BookingReminderService($lookup, $this->clock, $sender);

        self::assertTrue($service->send($booking->id));
    }

    public static function reminderCases(): iterable
    {
        return [
            'exactly 24 hours before check-in' => ['2027-01-21 12:00:00'],
            '8 hours before check-in' => ['2027-01-20 20:00:00'],
            'only 1 second before check-in' => ['2027-01-20 12:00:01'],
        ];
    }

    #[DataProvider('withoutReminderCases')]
    public function testRejectsReminderSending(string $dateTime): void
    {
        $checkInAt = $this->utc($dateTime);

        $booking = $this->booking(checkInAt: $checkInAt);

        $lookup = $this->lookupReturning($booking);

        $sender = $this->createMock(ReminderSender::class);
        $sender->expects(self::never())->method('send');

        $service = new BookingReminderService($lookup, $this->clock, $sender);

        self::assertFalse($service->send($booking->id));
    }

    public static function withoutReminderCases(): iterable
    {
        return [
            'more than 24h before check-in' => ['2027-01-21 15:00:00'],
            '24 hours and 1 sec before check-in' => ['2027-01-21 12:00:01'],
            'check-in passed for more than 1.5h' => ['2027-01-20 10:30:00'],
            'check-in passed for only 1 sec' => ['2027-01-20 11:59:59'],
            'exactly at check-in time' => ['2027-01-20 12:00:00'],
        ];
    }

    #[DataProvider('unconfirmedBookings')]
    public function testRejectsUnconfirmedBooking(string $status): void
    {
        $checkInAt = $this->utc('2027-01-20 15:00:00');

        $booking = $this->booking(status: $status, checkInAt: $checkInAt);

        $lookup = $this->lookupReturning($booking);

        $sender = $this->createMock(ReminderSender::class);
        $sender->expects(self::never())->method('send');

        $service = new BookingReminderService($lookup, $this->clock, $sender);

        self::assertFalse($service->send($booking->id));
    }

    public static function unconfirmedBookings(): iterable
    {
        return [
            'status pending' => ['pending'],
            'status cancelled' => ['cancelled'],
            'status expired' => ['expired'],
        ];
    }

    public function testRejectsNonExistingBooking(): void
    {
        $booking = $this->booking();
        $lookup = $this->lookupReturning($booking);

        $sender = $this->createMock(ReminderSender::class);
        $sender->expects(self::never())->method('send');

        self::assertFalse((new BookingReminderService($lookup, $this->clock, $sender))->send(self::MISSING_BOOKING_ID));
    }

    public function testThrowsSenderException(): void
    {
        $booking = $this->booking();

        $lookup = $this->lookupReturning($booking);

        $sender = $this->createMock(ReminderSender::class);
        $sender->expects(self::once())->method('send')->willThrowException(new LogicException('Sender exception'));

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Sender exception');

        (new BookingReminderService($lookup, $this->clock, $sender))->send($booking->id);
    }

    public function testThrowsLookupException(): void
    {
        $lookup = $this->createStub(BookingReminderLookup::class);

        $lookup->method('findById')->willThrowException(new LogicException('Lookup exception'));

        $sender = $this->createMock(ReminderSender::class);
        $sender->expects(self::never())->method('send');

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Lookup exception');

        (new BookingReminderService($lookup, $this->clock, $sender))->send(self::MISSING_BOOKING_ID);
    }
}