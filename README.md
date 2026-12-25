# PHP-Testing

**A hands-on laboratory for software testing, PHPUnit and reliable PHP backend development.**

PHP-Testing is an independent, framework-free learning project created as the practical companion to **Module 14 — Software Testing & PHPUnit** of the PHPMastery course.

The goal is not simply to learn PHPUnit syntax or make tests pass. It is to learn how to design meaningful automated tests that verify business contracts, detect regressions, expose defects and provide evidence that backend components behave correctly.

The exercises progress from isolated PHP classes to services with controlled dependencies and integration tests against a real MySQL database. Many examples are inspired by the business rules of MiniStay, a hotel booking application, where correctness, security and data consistency are especially important.

## Technology stack

| Technology               | Purpose                                               |
|--------------------------|-------------------------------------------------------|
| PHP 8.3+                 | Framework-free application and test code              |
| PHPUnit 12.5             | Automated testing, assertions and test doubles        |
| Composer                 | Dependency management and PSR-4 autoloading           |
| MySQL / InnoDB           | Real database integration testing                     |
| PDO                      | Database access, prepared statements and transactions |
| Xdebug / PCOV (optional) | Code coverage analysis                                |

## Learning roadmap

The project accompanies 14 core lessons, a supplementary mutation testing lesson and six cumulative coding challenges.

| Area                    | Topics                                                                                    |
|-------------------------|-------------------------------------------------------------------------------------------|
| Testing fundamentals    | Unit, integration, functional and end-to-end testing; choosing the appropriate test level |
| PHPUnit fundamentals    | Configuration, assertions, exception testing and test execution                           |
| Test design             | Arrange–Act–Assert, descriptive names, fixtures, lifecycle hooks and isolation            |
| Input coverage          | Named data providers, edge cases and boundary value analysis                              |
| Testable architecture   | Dependency injection, interfaces and deterministic time handling                          |
| Test doubles            | Dummies, stubs, fakes, spies and mocks; result and interaction verification               |
| Database integration    | Real SQL queries, PDO, constraints, isolated fixtures and transaction-based cleanup       |
| Business services       | Transaction ownership, atomicity, commit and rollback verification                        |
| HTTP and security       | Functional testing concepts, authentication, authorization and security scenarios         |
| Test-driven development | Red → Green → Refactor                                                                    |
| Test quality            | Regression testing, line/branch/path coverage and mutation testing                        |

The roadmap describes the full learning scope, not a claim that every topic already has a complete automated implementation in this repository.

## Practical examples

| Component or scenario         | What the exercises verify                                                                                  |
|-------------------------------|------------------------------------------------------------------------------------------------------------|
| Calculator and booking prices | Basic assertions, invalid input and integer overflow                                                       |
| Guest capacity                | Minimum and maximum values, invalid capacity and boundary cases                                            |
| Cancellation policy           | The 48-hour deadline and daylight saving time edge cases                                                   |
| Token expiry and validation   | Fixed clocks, expiration boundaries and token hash validation                                              |
| Booking periods               | Calendar nights, leap years, long stays, half-open intervals and symmetric overlap checks                  |
| Booking reminder service      | A 24-hour reminder window, correct recipient and booking ID, sender interactions and exception propagation |
| PDO user repository           | Persistence, lookup behavior and unique constraints in MySQL                                               |
| Stock reservation service     | Committed changes, exhausted stock and rollback after a failed order insertion                             |

These are small, focused exercises rather than a complete booking application. They make it possible to study individual testing techniques before applying them to a larger system.

## Project structure

``` text
PHP-Testing/
├── src/                 # PHP classes and services under test
├── tests/
│   ├── Unit/            # Fast tests without external infrastructure
│   ├── Integration/     # Tests using real MySQL and PDO
│   └── Support/         # Test helpers, database connections and frozen clocks
├── database/            # Database setup and schema resources
├── composer.json        # Dependencies and PSR-4 configuration
├── phpunit.xml          # PHPUnit configuration and test suites
└── README.md
```

## Getting started

### Requirements

- PHP 8.3 or later (64-bit, with the extensions required by PHPUnit)
- Composer
- MySQL with InnoDB and the `pdo_mysql` extension for integration tests

From the project root, install the dependencies:

``` bash
composer install
```

### Run the unit tests

``` bash
php vendor/bin/phpunit --testsuite Unit
```

Run a specific test class with readable TestDox output:

``` bash
php vendor/bin/phpunit --filter BookingPeriodTest --testdox
php vendor/bin/phpunit --filter BookingReminderServiceTest --testdox
```

Unit tests do not require a running MySQL server or an SMTP connection.

### Run the integration tests

Prepare the dedicated `php_testing_test` database using the project's database schema and configure the restricted `php_testing_runner` MySQL account. The account used by the tests should have only the necessary data access permissions (SELECT, INSERT, UPDATE and DELETE), not schema administration privileges.

Set `TEST_DB_PASSWORD` in the current terminal session before running integration tests.

**Windows CMD:**

``` bat
set "TEST_DB_PASSWORD=your_test_database_password"
```

**PowerShell:**

``` powershell
$env:TEST_DB_PASSWORD = 'your_test_database_password'
```

**Bash:**

``` bash
export TEST_DB_PASSWORD='your_test_database_password'
```

Run the integration suite:

``` bash
php vendor/bin/phpunit --testsuite Integration
```

Run all configured suites after the test database has been prepared:

``` bash
php vendor/bin/phpunit
```

> **Database safety:** Never run integration tests against a development or production database. Use a dedicated test database, restricted credentials and a database-name safety check. Do not commit real credentials.

## Testing philosophy

### Test the contract, not the implementation

Tests should describe observable behavior and business rules. They should remain useful after a refactor that preserves those rules. Expected results must be independent of the production algorithm, and test inputs must respect the documented domain.

### Use test doubles deliberately

A stub supplies controlled inputs; a mock verifies relevant interactions. A frozen clock makes time-dependent tests repeatable. Real value objects are preferred when they are simple and deterministic. Mocking every dependency is not the objective.

### Distinguish repository tests from service tests

| Repository integration tests                | Transactional service integration tests                                                             |
|---------------------------------------------|-----------------------------------------------------------------------------------------------------|
| Verify SQL, persistence and constraints     | Verify multi-step business operations and atomicity                                                 |
| The test may own the transaction            | The service owns the transaction in these exercises                                                 |
| Rollback can provide test isolation         | Use committed fixtures and targeted cleanup                                                         |
| Inspect results through the test connection | Verify committed state through an independent connection and check that no transaction remains open |

A mocked call to a repository is not proof that database changes were committed or rolled back correctly. Those guarantees require tests with real infrastructure.

### Verify that tests can fail for the right reason

Regression tests preserve previously working behavior. Manual mutation experiments temporarily introduce a deliberate defect, confirm that a test detects it, and restore the original implementation:

``` text
GREEN → RED → GREEN
```

Examples include changing a comparison boundary, returning the day component instead of the total number of nights, or removing a required sender call. High code coverage alone does not prove that a test suite detects meaningful defects.

## Project status and direction

This is an ongoing educational repository. Lesson exercises are followed by independent coding challenges, code reviews, corrections and mutation experiments. The long-term objective is to transfer these techniques to MiniStay and to future PHP and Laravel backend projects, including reliable automated test suites suitable for CI/CD.

## Further reading

- [PHPUnit 12.5 documentation](https://docs.phpunit.de/en/12.5/)
- [PHPUnit command-line test runner](https://docs.phpunit.de/en/12.5/textui.html)

------------------------------------------------------------------------

**The objective is not to write more tests, but to write tests that provide stronger evidence of correct behavior.**
