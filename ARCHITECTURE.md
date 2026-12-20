# Workfield

The main flow begins with php pages and csrf forms. The next stage handles role and state checks. The output is pdo database.

~~~mermaid
flowchart TD
    A["PHP pages and CSRF forms"] --> B["Role and state checks"]
    B --> C["PDO database"]
~~~

## Walkthrough

Register a fictional employer and applicant. Publish a role, apply and update its stage. Use a temporary test mailbox for verification and recovery.

## Verification

The verification suite covers SQLite and MySQL, sign-in, recovery-code reuse, stale sessions, search, applications and reports. Check GitHub Actions for the PHP execution result.
