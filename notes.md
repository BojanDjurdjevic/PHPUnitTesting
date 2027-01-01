# Beleške iz coding challenge

### ch3 InventoryRepository:

1. Mutacija:
 u decreaseAvailable() izbacujemo available_units > 0 iz upita.
 Predviđanje:
 Očekujemo da padnu sledeći testovi:
 u provideru availableStatusCases dataset sold out - UNSIGNED već ne dozvoljava da se ide ispod nule
 isto očekujemo i u testu testDoesNotGoBelowZeroOnRepeatedCall() prilikom $second poziva
 Rezultat:
 Upravo kako smo i predvideli, testovi su pali sa greškom:
 PDOException: SQLSTATE[22003]: Numeric value out of range: 
 1690 BIGINT UNSIGNED value is out of range in '(`php_testing_test`.`testing_inventory_days`.`available_units` - 1)
 PHPUnit ovde prijavljuje grešku (E, izuzetak baze), a ne neuspelu proveru (F). 
 Obe stvari su RED, ali je razlika vredna jedne rečenice, jer pokazuje kako ovaj mutant izgleda u ispisu.
 Mutant je uhvaćen zato što je MySQL u strogom režimu. 
 U blažem režimu bi 0 - 1 na UNSIGNED koloni bio odsečen na 0, UPDATE ne bi promenio ništa, 
 a rowCount() bi bio 0, pa bi metoda vratila false i test bi ostao zelen. 
 
 2. Mutacija:
 Uslov u decrementAvailable(): izbacujem is_closed = 0
 sada pčekujem pad u provideru:
 dataset closed with units jer očekujemo da u prvoj proveri imamo false a sada dobijamo true
 jer će se izvršiti umanjenje bez obzira na to što je zatvoren date
 Rezultat: kao što sam očekivao 
 Changes only open available day and leaves others untouched with closed·with·units je pao
 
 3. Mutacija:
 Granica u findBookableDays(): < u <= u date_until
 Predviđanje:
 Očekujemo da to uhvati fixture -> $this->addRow($this->roomKey, '2027-01-30', 3, false);
 u testu testReturnsOnlyBookableDaysInAscendingOrder()
 jer period smo postavili do 01-30 a taj datum je na granici i on će sada ući u upit
 Takođe, to mora da uhvati i test testReturnsEmptyArrayWhenNoBookableDays()
 jer sada umesto praznog niza [] dobijamo jedan bookable day
 Rezultat: pala su upravo 2 testa iz predviđanja.
 
 4. Mutacija
 Podrazumevana vrednost u addDay(): bool $isClosed = false u true
 Predviđanje: testDayIsOpenWhenClosedFlagIsOmitted pada
 Rezultat: prema predviđanju, pao je upravo testDayIsOpenWhenClosedFlagIsOmitted
 
 5. Mutacija:
 izbacimo ORDER BY iz findBookableDays()
 Predviđanje:
 a) Pretpostavka je da će to biti preživeli mutant jer po defaultu DB vraća prema ključu
 b) Dok eventualno izmena ASC u DESC bi bilo uhvaćeno sa testReturnsOnlyBookableDaysInAscendingOrder
 Rezultat:
 a - baš kao što sam predvideo, sve zeleno
 test dokazuje da je rezultat sortiran, ali ne da je zasluga ORDER BY-a, a SQL standard bez njega redosled ne garantuje.
 b - upravo prema predviđanju -> pao je test jer očekuje ASC order
 
 NA KRAJU:
 pokrenuta su 2 testa uzastopno i oba su vratila isti GREEN result:
 OK (22 tests, 43 assertions)
 Napomena: kao što se vidi u ispisu, poštovao sam ciklus GREEN-RED-GREEN, tj
 nakon svake mutacije i vraćanja pokretao sam test.
 
 Takođe sam kao admin u bazi pokrenuo SELECT COUNT(*) nad tabelom i nije bilo promene brojke između pokretanja testova.
 
 ODGOVORI:
 
 1. Vlasnik transakcije je ovde sama test klasa. Ona pokreće transakciju kroz setUp a rollbackuje i čisti kroz tearDown(),
    Transaction se NE poziva iz repositorijuma.
 
 2. Repozitori je korišćen isključivo u Act delu dok sam za arrange pripremu radio sa sirovim sql kroz helpere add/readRow().
    Tako sam obezbedio nezavisnost od subjekta testa.
    korišćenje istog repository-ja u pripremi i u proveri bi moglo da prikrije grešku (dve greške se poklope), 
    dok sirov SQL vraća ono što baza zaista čuva i tako možemo valjano da poredimo.
 
 3. Koristio sam nasumični 32-karakterni ključ po svakom testu, a svaki red je u sopstvenoj sobi. 
    Takođe, imamo rollback nakon svakog testa a nijedan test ne pretpostavlja praznu tabelu.
    Imamo poseban nalog sa ograničenim pravima, 
    provera SELECT DATABASE() u TestDatabase koja odbija rad van testne baze, 
    i nijedan test ne izvršava DDL (implicitni commit bi pokvario rollback). 
    Nasumični ključ ne ugrožava determinizam, jer ponašanje ne zavisi od njegove vrednosti.
 
 4. Ne. Ovde je suštinnska razlika između ovog i narednog zadatka i lekcija 10 i 11. Ovaj test 
    ne može da dokaže atomicity jer:
    Testovi dokazuju ponašanje jedne naredbe u jednoj konekciji, jedan poziv po jedan.
    Konkurentnost: dve konekcije koje istovremeno smanjuju poslednju jedinicu nisu testirane. 
    Sam UPDATE ... WHERE available_units > 0 je atomičan za taj red, ali to ovi testovi ne dokazuju.
    Rezervacija boravka od više noćenja traži više smanjenja, a ako treći padne, prva dva moraju da se vrate. 
    To je atomičnost poslovnog procesa, kojom vlasnik transakcije postaje servis, 
    a rollback tada više nije čišćenje nego ponašanje koje se testira.
 
 5. Mutacije su detaljno opisane gore pre odgovora.

----------


@@sql_mode
ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION

SELECT CAST(0 AS UNSIGNED) - 1;
MySQL said: Documentation
1690 - BIGINT UNSIGNED value is out of range in '(cast(0 as unsigned) - 1)'

Nakon: SET SESSION sql_mode = ''; - dobijamo isti rezultat.

Nakon: SET SESSION sql_mode = 'NO_UNSIGNED_SUBTRACTION'; -1

