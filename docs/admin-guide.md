# Administrator guide

## Before the competition

1. Sign in through [the staff entry point](../Admin/login.php) with an administrator account. See [installation](operations.md) for account creation.
2. In **Website Settings**, set the site title, registration availability, support contacts, and participant display options. Configure the volunteer registration deadline and allowed colleges if used. Use **About page** for the organization's profile and **Notices** for announcements.
3. In **Teams**, review the roster, leader account, and team details. Use the member editor for corrections before attendance verification. Handle CSV exports and contact details as internal records.
4. In **Volunteers**, review applications, set the account state, choose a role name, and grant only the needed feature actions. **Pending** and **Suspended** accounts cannot enter the volunteer workspace. Any assigned edit, delete, reply, or create permission also grants view for that feature.
5. In **Exams**, create the exam and set its duration and availability. Associate each question with the intended exam. Enter the prompt, public examples, and up to four hidden input/output pairs. Check output formatting and verify the judge on staging before opening the exam.
6. In **Certificate Settings**, set the title, subtitle, event, organizer, date, venue, logo URLs, and signature image URLs. The same configuration supplies branding and event details for individual, bulk, and organizer certificates. Organizer certificates use the **of Appreciation** subtitle.

## During the competition

- Open the correct exam from **Exams**. Participants must sign in, accept the rules, and enter fullscreen.
- Review arrival and support issues in **Help desk**. Replies are scoped to the signed-in team and its leader account. Use **Notices** for messages meant for all teams.
- Review submissions and activity in **Submissions** and **Exam activity**. If an attempt needs to be reset, select the intended team and exam, use the reset control, and have the team rejoin. A reset archives monitoring state and replaces the attempt. It is distinct from reversing a scoring decision.

## Monitoring and results

| Signal | Effect |
| --- | --- |
| Browser reports the exam document hidden | First counted incident warns, second ends the attempt. A logged hidden-tab event normally deducts 100 points. |
| Focus lost, fullscreen exit, or page leave | Logged separately and can stop active question time. These signals do not count as hidden-tab incidents. |
| Screenshot shortcut | A signal for review. A confirmed incident deducts 50 points. |
| Copy or paste | A signal for review. A confirmed incident deducts 20 points. |
| Cut or drop | Logged signals without a corresponding deduction in the current scoring rules. |

Each solved question earns 100 points. Rank eligible teams by net points, then solved count, then elapsed time to the last solve when available. Exact ties share the same competition rank. Teams with no solve or a cancelled attempt are unranked. The podium displays up to three distinct ranked groups, while the team list shows competition ranks, which can skip numbers after ties.

In **Results**, select the exam and review the incidents. Close the exam and resolve pending scoring reviews before selecting **Publish official standings**. Publishing stores a snapshot for the exam. The current publishing form does not overwrite that snapshot.

If a desktop appears to miss a tab switch, compare **Exam activity** with the participant's report. A focus change can leave the exam page visible, especially with another window or monitor. If a same-window tab change produces no event, check the browser's monitoring request, response status, and server logs before drawing a conclusion.

## Attendance and certificates

### Participants

Open **Admin → Certificates**, choose **Present**, **Not present**, or **Awaiting verification** for each person, and select **Save attendance**. The team-wide buttons save immediately. Replaced roster members require verification for their new identity. Use **Open certificate** for a verified participant or **Print verified certificates** to print in batches.

### Organizers

Open **Admin → Volunteers → Organizer attendance** and save the volunteer's status. An active volunteer marked **Present** can print or save their certificate from the volunteer dashboard. The print page rechecks attendance on each request. Changing the status blocks future access through the existing link. It cannot recall a previously saved copy.

For both types, blank signature slots are omitted. Before distribution, check the recipient spelling, verify the logos and signatures load, and scan a sample QR. The QR is a readable snapshot, with no live authenticity check. Share the certificate with the same care as a document containing the printed identity and team results.
