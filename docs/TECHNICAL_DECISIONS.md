# Technical Decisions

| Decision | Reason | Other option |
|---|---|---|
| **Laravel 13** | Supported with security fixes until 17 March 2028; Laravel 12 only until 24 February 2027. The admin project already used it | Laravel 12 |
| **Admin project as the base** | It was already Laravel, with tests | Starting empty |
| **Player pages keep their own CSS and JavaScript** | The design had to stay. A new framework would have meant drawing every page again | Rewriting with Bootstrap or Vue |
| **Games stay as separate files in frames** | They are complete programs; only small repairs were needed | Building them into the pages |
| **Games are under `/arcade`** | `/games` is the page of the Game Library | Renaming the page |
| **Two logins (guards)** | Players and administrators have different data and rules | One table with a role |
| **Roles as an enum with policies** | Three fixed roles. A package such as spatie/laravel-permission is useful when roles are changed while the program runs, which nobody asked for | spatie/laravel-permission |
| **A ledger for rewards** | Every XP has a reason and a day, and the database itself refuses a second reward for the same thing | Only a total |
| **Imported progress never ranks** | A guest's data comes from the browser and can be edited | Trusting it |
| **No "remember me" for players** | The old website had none; the login ends when the browser closes, or after one day without use | Adding it |
| **A Super Admin may approve their own article** | A group may have only one Super Admin. The history shows both names | Forbidding it |
| **Uploaded pictures are drawn again as WebP** | Removes hidden data such as places in photos and most attacks inside picture files | Keeping the upload |
| **Contact form stays a demonstration** | Where messages go and how long they are kept is a decision of the group, see [MAIL_AND_CONTACT_GUIDE.md](MAIL_AND_CONTACT_GUIDE.md) | Storing or emailing messages |
| **Hashes for scripts of other websites** | A changed file must not run in PlaySphere. Where a hash is not possible, this is documented | Copies of the scripts in the project |
| **Port 8001** | Port 8000 is used by the admin project | 8000 |
| **Own database name, checked by the program** | The program stops when it is pointed at another database | Trusting the settings |
| **Cache in files, sessions in the database** | Works without extra programs; logging out other devices needs no extra table | Redis |
| **opcache in the start file** | Pages took about 0.06 seconds instead of 0.45 in a measurement on this computer | PHP's default |
| **bcrypt with 12 rounds and at most 72 characters** | Old passwords keep working. OWASP names Argon2id first and asks for at least 10 rounds with bcrypt | Argon2id: possible later, because Laravel can renew a hash at login |
