# ATACJL regression tests

Run the repository smoke suite from the project root:

```sh
php tests/run.php
```

The runner executes authorization, security, English-only and email-onboarding smoke tests, then runs `php -l` over every PHP source file. Database integration suites (`login-throttle-db-integration.php` and `form-protection-db-integration.php`) require a disposable MySQL database and should be run separately after configuring the test environment; they are intentionally not run by the default suite.
