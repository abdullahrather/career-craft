# Finding jobs and applying

Search, prepare and fill in, with your review before anything goes to an employer.

## Find jobs

**Find jobs** searches free public job sources and keeps what it finds as one shared list:

| Source | What it gives | Key |
|---|---|---|
| [Bundesagentur für Arbeit](https://www.arbeitsagentur.de/jobsuche/) | Germany's largest job board, searched by title and place; each job's description is read from its details | none |
| [Arbeitnow](https://www.arbeitnow.com) | the newest jobs, mostly in Germany, as a feed without search | none |
| [Adzuna](https://developer.adzuna.com) | a search across German job boards, with short descriptions | a free key in `ADZUNA_APP_ID` and `ADZUNA_APP_KEY`; left out without one |

- **In the background:** a search shows the jobs already found straight away, and fetches new ones; the list updates as they arrive. Each source is asked the same search at most once an hour.
- **One form:** titles without the gender note "(m/w/d)", descriptions as plain text without web addresses, remote or hybrid where the source says so, and salaries only when the employer gives them (not Adzuna's estimates).
- **Duplicates merged:** the same job on two sources (the same title, company without its legal form, and place) is one job with both links.
- **Analyse:** any job opens as a job post, ready for the match score, a tailored CV and a cover letter. Jobs no source has shown for 30 days drop out of the list.
- **Best match first:** jobs are ranked by your career profile, calculated rather than guessed. Each of your skills in a job's title counts 3 points, and in its description 1 (other names count too, so "Postgres" matches "PostgreSQL"). Each word of your headline and job titles in the job's title counts 2. Each card lists the skills of yours the job asks for. Without skills or job titles in the profile, or with "Newest first", the newest jobs come first. A job's points are kept per profile, and worked out again only when the job or the profile changes.
- **Not interested:** hides a job for you, with Undo. Words from the titles you hide rank similar jobs lower, unless your own profile uses them: hiding a "Sales Manager" lowers other sales jobs, but not your "Developer" ones.
- **Filters:** work mode (remote, hybrid or on site) and "only with a salary".
- **Companies you follow:** paste a link to a company's job board on [Greenhouse](https://developers.greenhouse.io/job-board.html), [Lever](https://github.com/lever/postings-api) or [Ashby](https://developers.ashbyhq.com/docs/public-job-posting-api) (the board, or one of its jobs). Its open jobs join the list straight away, with salaries where Lever or Ashby boards show them. No key is needed.
- **Company pages:** a company's name on a job, or in Companies you follow, shows its jobs alone, with how many are open, where and how it hires, and whether you follow its board.
- **Saved searches:** save the search on the page, including a company page, with an email every day or every week. Up to 20 per person; open one to run it again, or change or delete it.
- **Daily refresh:** the `scheduler` service in `compose.yaml` runs `php artisan careercraft:refresh-jobs` every morning at 06:00. It fetches each followed board and each saved search again, and deletes jobs no source has shown for 30 days. Run the command yourself to refresh at any time.
- **Job alerts:** at 07:00 the scheduler runs `php artisan careercraft:send-job-alerts`. Each saved search that is due emails the jobs found since it was last checked, up to 10 of them best match first, in your language. Nothing new, no email; only confirmed email addresses get alerts. In development they land in Mailpit.

## Apply queue

Speed without bots that apply unattended: each job is prepared for you, and nothing goes to an employer without your review.

- **Queue:** "Queue" on a job in Find jobs. The post is analysed, then a copy of the CV you chose is tailored to it and a letter is written in the post's language, in the tone you chose. All of it happens in the background; with the local AI it takes a few minutes per job.
- **Limits:** 10 jobs a day per person, none once the day's AI allowance is used, and each job once (a skipped job can be queued again).
- **Review:** one page per job with the match, the tailored CV's suggestions to accept or reject, and the letter with anything marked to confirm. Suggestions left undecided keep your own words.
- **Answers to common questions:** each job also gets answers to "Why do you want to work at this company?" and "Why are you a good fit for this role?", in the post's language, from your profile only and checked by the fact guard; anything it can't find in your profile is shown before you paste the answer. Your salary expectation, notice period, earliest start and work permit, entered once under Application details in the career profile (never on a CV), are shown beside them. Everything has a Copy button, and the answers can be written again.
- **Approve:** saves the tailored CV as a version and adds the job to your applications in Applied, with copies of the CV and letter and "Prepared with the apply queue" on its timeline. Then you apply on the job's page.
- **Log:** every job approved or skipped stays listed, with when it was queued and decided.

## Browser extension

The `extension/` folder holds a Chrome and Edge extension that fills application forms on Greenhouse, Lever, Personio and Workday from CareerCraft. You check the form and press submit yourself; it never submits.

- **Install:** open `chrome://extensions` (or `edge://extensions`), turn on developer mode, choose "Load unpacked" and pick the `extension` folder.
- **Connect:** under Settings → Browser extension, make a token (shown once; it can only read what the extension needs and log a submitted application, and can be revoked) and paste it into the extension with the CareerCraft address (`http://localhost:8000`).
- **Fill:** on a job's application form, press "Fill this form". For a job in your applications, it fills your name, email, phone, place, LinkedIn, GitHub and website, your application details, and the queue's answers to common questions that the fact guard checked and flagged nothing in, and attaches the CV and letter recorded for the job. Only empty fields are filled, each value once; dropdowns and questions about gender, ethnicity, disability or veteran status are left to you.
- **Personio and Workday:** Personio forms have no letter slot, so the letter goes under "Other". Workday asks you to sign in to the employer's site first and spreads the form over several steps; press "Fill this form" on each step.
- **Log it:** after you submit, open the extension again in that tab (the site's confirmation page is fine) and press "I submitted it". The application goes on its timeline and, if it was in Saved, moves to Applied with today's date.
- **Permissions:** the extension works on a tab only when you press its button, and talks only to CareerCraft on `localhost`.
- **API:** `/api/extension/profile`, `/api/extension/application?url=…` and `/api/extension/applications/{id}/documents/{cv|letter}` to read, and `POST /api/extension/applications/{id}/submitted` to log a submission, with the token as a bearer token. 60 requests a minute.
