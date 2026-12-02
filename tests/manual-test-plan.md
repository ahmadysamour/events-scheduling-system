# Integration and acceptance test plan (pending live XAMPP)
Use a fresh database and fictitious participants. Record actual results and screenshots after execution.

| Test | Steps | Expected result | Actual / status |
|---|---|---|---|
| Setup | Import schema, run setup, open portal | Connection and pages work | Pending |
| Access | Open dashboard without session; login and logout | Organizer pages protected | Pending |
| UC-01 | Create future event with capacity 2 | Event appears with 2 available | Pending |
| UC-02 | Edit title and capacity after one registration | Details saved, registration preserved | Pending |
| UC-03 | Cancel event | No longer public; records preserved | Pending |
| UC-04 | Open participant list | Correct names and total | Pending |
| UC-05 | Open seat view | Capacity = registered + available | Pending |
| UC-06 | Compare future, past, canceled and full events | Only active future events, including full | Pending |
| UC-07/08/09 | Register with valid name/email | Record saved; seats decremented | Pending |
| Duplicate | Repeat same email on event with free seats | Rejected; no change | Pending |
| Full | Register when zero seats remain | Rejected; no change | Pending |
| Concurrency | Two independent sessions submit for last seat together | Exactly one succeeds | Pending |
| Rollback | Simulate DB update failure in isolated test DB | No partial registration persists | Pending |
| Security | Submit invalid data, invalid CSRF; request organizer list without login | Requests rejected safely | Pending |
| Compatibility | Test Chrome/Firefox/Edge and narrow viewport | Readable layout and usable forms | Pending |
| Recovery | Export DB then restore into test environment | Records and constraints preserved | Pending |
| Performance | Measure typical local requests with sample data | Target ≤3 seconds under stated conditions | Pending |
| Acceptance | Student performs end-to-end create/register/view/cancel | Expected workflow accepted | Pending |
