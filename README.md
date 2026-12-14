# <img src="public/favicon.svg" width="40" alt=""> CareerCraft

[![CI](https://github.com/abdullahrather/career-craft/actions/workflows/ci.yml/badge.svg)](https://github.com/abdullahrather/career-craft/actions/workflows/ci.yml)
[![Release](https://img.shields.io/github/v/release/abdullahrather/career-craft)](https://github.com/abdullahrather/career-craft/releases)
[![License: MIT](https://img.shields.io/github/license/abdullahrather/career-craft)](./LICENSE)
[![Last commit](https://img.shields.io/github/last-commit/abdullahrather/career-craft)](https://github.com/abdullahrather/career-craft/commits/main)

![PHP 8.5](https://img.shields.io/badge/PHP-8.5-777BB4?logo=php&logoColor=white)
![Laravel 13](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![Livewire 4](https://img.shields.io/badge/Livewire-4-FB70A9?logo=livewire&logoColor=white)
![Filament 5](https://img.shields.io/badge/Filament-5-FDAE4B)
![PostgreSQL 18](https://img.shields.io/badge/PostgreSQL-18-4169E1?logo=postgresql&logoColor=white)
![Redis](https://img.shields.io/badge/Redis-FF4438?logo=redis&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-2496ED?logo=docker&logoColor=white)

An AI-assisted job search platform. You keep one structured career profile, and CareerCraft turns it into tailored CVs and cover letters, finds jobs that fit, tracks every application, reads employer replies and helps you prepare for interviews. It's built for the German job market first, in English and German.

**Status:** complete, v0.16.0. Every planned feature is built, tested and released: the career profile and CV import, the CV builder, an AI writing assistant with a fact guard, job analysis with tailored CVs and cover letters, job search and alerts, the apply queue and browser extension, sending applications and reading employer replies, application tracking, interview prep, a public portfolio, insights, plans, support, workspaces for coaches and agencies, and the admin panel. Production readiness is covered too: data export and deletion, encryption at rest, backups, monitoring and alerts, browser tests, and the logo everywhere. All of it is in English and German, with a dark theme. It runs locally with Docker; there is no hosted version.

## Screenshots

| | |
|---|---|
| ![Job analysis: the required skills found in the profile, and a calculated match](docs/screenshots/1-job-analysis.webp) | ![The CV builder with the German Lebenslauf and its live A4 preview](docs/screenshots/2-cv-builder.webp) |
| ![A cover letter in DIN 5008 layout, next to its editor](docs/screenshots/3-cover-letter.webp) | ![The company brief, to read and print before the interview](docs/screenshots/4-company-brief.webp) |
| ![Mock interview feedback: a score per answer, the STAR parts and a stronger answer](docs/screenshots/5-mock-interview.webp) | ![A coach's workspace with the candidates it looks after](docs/screenshots/6-workspace.webp) |

## Career profile

One structured record of everything you have done, which every CV, cover letter and job match will be built from:

- About you: headline, the industry you work in or want to (optional), summary and contact details
- Work experience, with achievements as the bullet points a CV shows
- Education, skills with levels, projects, certificates, and languages at CEFR levels (A1 to C2, or native)
- Links, such as LinkedIn or a portfolio
- Entries can be added, edited, reordered and deleted, and a profile strength score lists what to add next
- An optional photo for German CVs, framed in the browser and saved as a 600 × 800 JPEG without the original file's metadata

## Writing assistant

Under the summary, achievements and descriptions in the profile, the AI suggests better wording:

- **Improve bullets:** a strong verb and a clear result for each achievement. Where a result has no number, it leaves a placeholder such as [X%] for you to fill in rather than inventing one.
- **Rewrite** the summary in two to four plain sentences.
- **Fix tone:** professional and confident, without changing the facts.
- **Translate** between English and German, with the job titles and phrases CVs use in each language.

Each suggestion is shown as a word-by-word diff to accept or reject, bullet by bullet. An accepted suggestion goes into the field, and nothing is saved until you press Save. It works with the free local model; each text goes to the AI on its own, which keeps a small model from mixing bullets up.

### Fact guard

Every suggestion is checked against your profile and the text it rewrites, so the AI can't slip an invented fact into your CV. A new employer, customer, school, degree, certificate, job title, technology, number or date is listed under the suggestion, which can't be accepted until you confirm it's true. A suggestion that couldn't be checked is treated the same way.

The check combines rules and the AI: numbers and, in English, names are compared directly; a title moved to another of your employers is caught from your jobs; the AI lists other claims, and a second, narrower question clears honest rewordings. The AI can add a flag but never remove one the rules found. A result told without a number ("improved reliability") isn't flagged: a small model can't tell it from honest rewording.

`vendor/bin/pest tests/Live` runs tricky cases against the real local model (Ollama must be running): every invented fact must be flagged, and honest rewordings must pass.

## Import

- **From a CV:** upload a PDF or Word file. A local AI model reads the text and suggests what goes where. The file isn't kept, and its text is deleted once it has been read.
- **From LinkedIn:** upload the data export LinkedIn lets you download (a ZIP of CSV files). It's read directly, without AI.
- Either way, you check every field before anything is saved. Personal details you already filled in are only replaced if you tick them, entries the profile already has are marked, and anything that doesn't fit the profile, such as a job without a start date, is listed as left out.

## CV builder

- Several CVs from the same profile, each with its own name, template and settings. A change in the profile shows up in all of them.
- Twelve templates, grouped in the picker, each with a small sketch of its layout:
  - **For any role:** Classic, Modern, Compact and Timeline (dates down the left, each job a step on a line).
  - **For a field:** Developer (skills as tags first, then projects with their links), Analyst (skills grouped by level, figures in results such as 25% or €1.2m in bold), Academic (education first, plain and formal), Designer (a bold colour header, projects first) and Creative (two columns, with skills, languages and certificates in a coloured sidebar).
  - **For a career stage:** Entry level (education and projects before work experience) and Executive (a large name, the profile in a box).
  - **For a country:** a German tabular Lebenslauf with personal details, photo and a signature line with place and date.
- All but Creative and the Lebenslauf are single-column with plain text in reading order, so applicant tracking systems read them as written. The picker marks Creative as best sent straight to a person, since job portals can mix up its columns.
- Each template starts with the section order that suits it. Picking another template brings its order, which can be changed again.
- The profile's links (website, LinkedIn, GitHub) sit at the top next to the email, clickable and shortened for reading: `https://www.example.com/` shows as `example.com`. The Lebenslauf lists them under personal details. They can be hidden, and the Word file has them as links too.
- Headings and dates follow the CV's language, so one profile gives an English CV ("Mar 2021 – Present") and a German one ("03/2021 – heute").
- **Translating the content:** when a CV's own texts aren't in its language, the editor offers to translate them.
  - The AI suggests a translation for the headline, summary, job titles, descriptions, bullet points, degrees, project roles and language names.
  - Company, school, project and certificate names stay as they are.
  - Each suggestion is fact-checked, and you accept, edit or reject it. Texts the AI kept as they were can be edited too.
  - Translations belong to that CV only, in the PDF, the Word file and the preview, and your profile keeps its wording.
  - A profile text changed later shows as written until it is translated again.
- A live preview that is the PDF itself: Gotenberg makes it after every change and pdf.js draws it page by page, so its pages and page breaks are exactly the download's. Choose the font and colour, and which sections to show in which order. Empty sections are left out by themselves.
- Length, text size and spacing: aim for one page, two pages or no limit, and set the text size (9 to 12 pt) and spacing (compact, normal or roomy). Choosing a length sets a size and spacing that suit it, which can be changed again. When the CV runs longer than chosen, **Fit to 1 page** or **Fit to 2 pages** finds the largest text size and roomiest spacing at which it fits, by making the real PDF (about six tries at most). If even 9 pt with compact spacing is too long, it says so and changes nothing. The Word file follows the text size, rounded to whole points.
- Saved versions: each one keeps the PDF (made the same way as the preview) and a Word file exactly as they were, so it's always clear what was sent. CVs can be duplicated to start a variant.
- A parser check on every version: the PDF is read back as plain text, the way an applicant tracking system reads it, and anything from the CV that doesn't come through as whole words is listed.
- Compare any two versions line by line, as a parser sees them.
- Word files use Arial or Georgia, which every computer has, since Word can't carry the CV's web fonts along.

## Job analysis

Paste a job post, or its web address, under **Jobs**. In the background, the AI reads the role, company, location, work mode (on site, hybrid, remote), seniority and the required and nice-to-have skills, in English or German.

- **Only what the post says:** a skill, title, company or place the AI names but the post doesn't is dropped. The post's language is worked out from its text.
- **Linked posts:** many job boards describe a post as structured data (schema.org `JobPosting`), which is used first; otherwise the page's text. Pages built in the browser can't be read, so paste those. Only public web pages are opened: no private or internal addresses, and every redirect is checked.
- **Your match, calculated:** each skill is looked up in your skills and languages, then in the rest of your profile, with common other names treated as the same (Postgres and PostgreSQL, Deutsch and German, REST-APIs and REST API). Required skills count three times as much as nice-to-have ones. The page shows which skills you have, where they were found, and which are missing, and the score updates as your profile changes.

### Tailored CV

From a job post, pick one of your CVs and choose **Tailor this CV**. CareerCraft makes a copy for that job, and the AI rewords its summary and the bullet points of your three latest jobs, in the CV's language, to bring forward what fits. Each suggestion appears on the CV page as a diff to accept or reject.

- **Nothing new added:** the AI only gets the job's skills you already have, and every suggestion goes through the [fact guard](#fact-guard). A flagged suggestion is accepted only once you confirm it.
- **Your profile stays as it is:** accepted changes show on the tailored CV only, and only while your profile still has the text they reword.
- **What the job asks for first:** in a tailored CV, your skills and bullet points that name one of the job's skills come first.
- **Before and after:** the match score for what this CV shows, before and after its changes. As nothing new may be added, it rises only when a change brings up a skill the CV didn't show yet.

### Cover letters

From a job post, choose **Write the letter**: in English or German (Anschreiben), formal, warm or confident, short or standard, and optionally with one of your CVs. The AI writes the subject and body from the job and your profile. You edit the address block, the person to greet, the subject and the text, with a live preview.

- **Fact guard on every paragraph:** the AI only gets the job's title, company and the skills you already have, never the post's full text, so it has no missing skill to claim. Anything your profile doesn't state is flagged, and the PDF can be made only once each flag is confirmed or taken out of the letter.
- **DIN 5008 layout:** the address field where a window envelope expects it, place and date, subject, greeting and closing in the letter's language, and "Anlage: Lebenslauf" when a CV goes with it. The letter takes its font and colour from that CV.
- **One PDF to send:** download the letter alone, or the letter followed by its CV as one file.

### LinkedIn

At the end of the career profile, **Suggest a headline and About** writes both from your profile, in English or German, within LinkedIn's limits. The fact guard checks the headline and every paragraph of the About; a flagged one can be copied only once you confirm it. You paste them into LinkedIn yourself: CareerCraft never signs in to LinkedIn.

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

## Sending by email

Applications go out from your own address, never from CareerCraft's.

- **Gmail:** "Send through Gmail" in the settings asks Google for permission to send email only (not to read it). The tokens are stored encrypted, the access token is refreshed when it runs out, and a test email is sent on connecting. If Google takes the permission back, the settings ask to connect again. See [Send and read with Gmail](#send-and-read-with-gmail-optional) for the Google setup.
- **Outlook:** "Send through Outlook" works the same way for personal and work Microsoft accounts, through Microsoft Graph with permission to send email only. A state value checked on the way back keeps a sign-in someone else started from being slipped in. See [Send and read with Outlook](#send-and-read-with-outlook-optional) for the Microsoft setup.
- **Your mail account:** under Sending email in the settings, enter your provider's mail server, port and encryption, and your user name and password (some providers, such as Gmail, need an app password). The password is stored encrypted and never shown again. Saving sends a test email to your address; only an account whose test went through can send. Outside development the server must be a public address on a mail port (465, 587, 25 or 2525). In development, Mailpit works as the server (`mailpit`, port 1025, no encryption).
- **Send by email:** on an application with its CV and letter recorded, check the recipient (an address found in the job post is filled in), the subject and a short note in the letter's language, then press Send. The recorded CV and letter go attached as PDFs.
- **Log and limits:** every email sent is listed on the application with its text and attachments, and noted on its timeline; an application in Saved moves to Applied. Up to 20 application emails a day.
- **Job board submission:** Greenhouse, Lever and Ashby only take applications through their APIs with a key from the employer, so CareerCraft sends by email instead.

## Replies from employers

Connect your mailbox, and employers' replies show up on the applications they're about.

- **Gmail:** "Read replies in Gmail" in the settings asks Google for permission to read email only (`gmail.readonly`: CareerCraft can't send, change or delete anything). The inbox is read once before it's saved, the tokens are stored encrypted, and the access token is refreshed when it runs out. If Google takes the permission back, checking pauses and the settings ask to connect again. See [Send and read with Gmail](#send-and-read-with-gmail-optional) for the Google setup.
- **Outlook:** "Read replies in Outlook" works the same way for personal and work Microsoft accounts, through Microsoft Graph with permission to read email only (`Mail.Read`). A state value checked on the way back keeps a sign-in someone else started from being slipped in, and Microsoft's newest refresh token is kept. See [Send and read with Outlook](#send-and-read-with-outlook-optional) for the Microsoft setup.
- **Connect by IMAP:** under Replies from employers in the settings, enter your provider's IMAP server, port and encryption, and your user name and password. Gmail, Outlook and most others need an app password (for Gmail: `imap.gmail.com`, port 993, SSL/TLS). CareerCraft logs in before saving, and the password is stored encrypted and never shown again. Outside development the server must be a public address on port 993 or 143.
- **What is read:** every 15 minutes the scheduler runs `php artisan careercraft:check-mailboxes`, which looks at the sender, subject and reply headers of new emails in the inbox; the first check goes back 30 days. Only an email about one of your applications has its text read, and only those are kept. Emails stay unread in your mailbox, and nothing is changed or deleted there. "Check now" checks at once, up to four times an hour. If an IMAP server numbers its emails afresh (a new UIDVALIDITY), the next check reads the last 30 days again; emails already kept aren't kept twice.
- **What counts as a reply:** a reply to an application email CareerCraft sent (by its thread), an email from the company's domain or with the company's name as its sender, or one from an applicant tracking system such as Greenhouse, Lever, Personio or Workday that names the company. Job alerts from LinkedIn, Indeed, StepStone and similar, and CareerCraft's own emails, are left alone. When the company has several of your applications, the job named in the subject wins.
- **On the application:** each reply is listed under Replies with its text, and noted on the timeline.
- **What happens next:** the AI reads each reply as a rejection, interview invite, assessment, request for information, offer, or something else, such as a note that your application arrived. The label shows on the reply. A rejection moves the application to Rejected, an invite or assessment to Interviewing, and an offer to Offer. Applications only move forward, so a late invite doesn't undo an offer, and nothing moves out of Rejected. An invite with a fixed time adds the interview, with its length and place, but only when the hour is written in the email, so a time the AI made up is left out. For everything except "something else", you get an email saying what came in and what changed, with the interview attached as a calendar file. If the AI is unavailable, the reply stays unlabelled and nothing changes.
- **Correcting a label:** under each reply, "This email is" shows its label, and you can change it there, or label one the AI couldn't read. What the old label did is taken back: the application returns to its column if nothing else has moved it since, and an interview the AI added is deleted. Then the new label is acted on in the same way, without the email to you. An interview time isn't read from the email again, so add it under Interviews. A later email that says the same, such as the same template for another job (the company's name and the job title aside), gets your label instead of the AI's, and the timeline says so. An email that is only similar is still read by the AI: with the local model, labels given to the AI as examples didn't change its answers reliably.
- **When a check fails:** the reason shows in the settings. If the server refused the login, checking pauses until you save the settings again or press Check now, so a changed password isn't tried against your server every quarter hour. Anything else, such as a server that didn't answer, is tried again with the next check.
- **Try it locally:** Docker Compose runs GreenMail, a demo mailbox (Mailpit can't be read over IMAP). Connect server `greenmail`, port 3143, no encryption, user `demo`, password `demo`; emails sent through `greenmail:3025` to `demo@careercraft.test` land in it.

## Applications

A board of every job you are going for: Saved, Applied, Interviewing, Offer and Rejected.

- **Add jobs:** "Track" on a job in Find jobs, "Track this job" on an analysed job post, or add one found elsewhere with its link and where you found it.
- **Move cards:** drag a card to another column or place, or change its status in the card, which works by keyboard too. The first move to Applied dates the application today, unless it already has a date.
- **What you sent:** on an application's page, record the CV version and cover letter you sent. A copy of each PDF stays with the application, so it shows exactly what went out even after the CV is deleted or the letter changed. Only a letter with nothing left to confirm can be recorded.
- **Contacts:** the people behind an application, such as the recruiter or hiring manager, with email, phone and LinkedIn links.
- **Notes:** dated notes on an application, newest first.
- **Timeline:** what happened to an application, in order: when it was added and where it was found, every status change, the documents recorded, and the notes and contacts added. It is worded when shown, in your language.
- **Tasks:** things to do by a day, such as a thank-you email. Tick one off when done; due and overdue tasks show on the dashboard.
- **Interviews:** a date, time, length and place (an address, a phone number or a video link). "Add to calendar" downloads an `.ics` file for Google Calendar, Outlook or Apple Calendar. The time is kept as entered, so the calendar shows the interview at that hour.
- **Follow-ups:** an application in Applied with no news for 7 days (you choose, under Reminders in the settings) and no open task is suggested for a follow-up on the dashboard.
- **Morning email:** at 07:30 the scheduler runs `php artisan careercraft:send-reminders`. It emails tasks due, interviews today and tomorrow, and applications to follow up. A follow-up is mentioned once per quiet spell, not every morning. Nothing to say, no email; it can be turned off in the settings, and only confirmed email addresses get it.

## Interview prep

"Practise for the interview" on an application's page lists the questions you are likely to be asked, to answer out loud.

- **About this job:** for an application tracked from an analysed job post, "Write questions" has the AI write six questions from the post: its duties, the skills it asks for and its level, each with what it tests. The AI gets only the post, nothing from your profile. With the local model it takes about 5 to 15 seconds, in the background; the questions are kept with the application and can be written again.
- **Common questions:** behavioural questions for everyone, then questions for the kind of role the job title names (software, data, design, product or sales), for its level (from the analysed post, or words such as "Senior" or "Werkstudent" in the title), and about the company.
- **In the interview's language:** the questions are in the job post's language, so a German post gets German questions whatever language the page is in. Without an analysed post, they follow the page.
- **Mock interview:** "Mock interview" on the practice page starts a written interview. An AI interviewer opens with "Tell me about yourself", then asks up to three questions about the job (those written from the post, or else the ones for the kind of role), one for the level, one about how you work, and why this company. After each answer it asks one follow-up on what you said, then moves on, and after the last it ends the interview. CareerCraft keeps this order; the AI only words what the interviewer says, and its words appear as it writes them. With the local model each reply takes about a second.
- **No verdict during the interview:** the interviewer is told not to judge or praise answers or give tips, so it stays like a real interview. The local model sometimes still says something like "That sounds effective". End an interview at any time and start a new one; each is kept with the application.
- **Feedback afterwards:** when the interview ends, the AI reviews each answer together with its follow-up, in the interview's language. It scores from 1 to 5 how well the answer shows what the job asks for (its title, level and required skills from the analysed post). For a question that asks for an example, it marks which parts of the STAR method are there: the situation, your task, what you did and the result. Then it writes what works, the most important thing to improve, and a stronger answer built from yours, with gaps left as placeholders in [brackets] for you to fill in. A number in that answer that you never said becomes a placeholder too. With the local model it takes about 5 seconds per answer, in the background; if it fails, "Try again" goes on from the answer that failed. An answer telling the AI to give a high score is ignored.
- **Limit:** the local model sometimes still adds details of its own to the stronger answer, such as a result in words or, when you gave no example, a whole made-up one. The page says so under each one: keep only what is true for you.
- **Spoken answers:** "Speak your answer" under the answer box turns what you say into text, added after anything you typed, so you can correct it before sending. By default the browser does this as you speak, in the interview's language. Chrome and Edge send the audio to Google or Microsoft for it, and the page says so; browsers without speech recognition, such as Firefox, don't show the button. With a [local Whisper server](#spoken-answers-with-whisper-optional) set up, the browser records instead, and the app has your recording turned into text when you stop, so the audio stays on your machine. With the small Whisper model on the processor, a ten-second answer took about 6 seconds.
- **Company brief:** "Company brief" on an application's page or the practice page is one page to read before the interview, with a Print button that leaves out the menu. It shows the next interview you entered, the contacts recorded for the application, and which of the post's required skills your profile shows, so you have an example ready, and which it doesn't, so you can prepare an honest answer. For an analysed job post, "Write the brief" has the AI write, in the post's language, what the company does, the role, what they look for, and three to five questions to ask them. The AI gets only the post and is told to add nothing it knows or guesses about the company; a sentence or item with a number the post doesn't contain, such as a founding year, is left out. CareerCraft doesn't search the web, so the page suggests the company's own website too. With the local model it took 6 to 20 seconds, in the background.

## Portfolio

"Portfolio" in the menu turns your career profile into a public page at `/p/your-name`, to link from applications and LinkedIn.

- **Made from the profile:** the page shows your name, headline and place, then your summary, experience, projects, education, skills, languages, certificates and links, as they are in your profile now. Changing the profile changes the page; there's nothing to write twice.
- **You choose what's public:** tick the sections to show, including your photo, email address and phone number. The phone number is off at first. Your salary expectation, notice period and other application details are never on the page.
- **Its address:** suggested from your name, such as `jonas-keller`, or `jonas-keller-2` when that's taken. Lowercase letters, digits and hyphens.
- **CV to download:** pick one of your saved CV versions, and visitors get its PDF.
- **Themes:** Clean (white cards on a light background), Bold (a coloured band behind your name and coloured section titles) or Minimal (plain text with thin lines between sections, like a printed page). Each works in light and dark mode.
- **Published or not:** the page, its photo and its CV can only be seen while the page is published. Until then, the address isn't found, except by you when you're signed in: "Preview your page" shows it with a note that only you can see it, so you can choose a theme before going public.
- **Safe to show:** only web addresses (`http` and `https`) in your projects, certificates and links become links, and everything else on the page is shown as plain text.
- **Share links:** in the CV editor, make a private link to a saved version for each person you send it to, such as "Recruiter at Nordwind". The link (`/cv/…`, with a part no one can guess) opens the PDF in the browser, and the list shows how often each one was opened and when last, such as "Opened twice". Your own opens while signed in don't count, and neither do link checks that only ask whether the link exists. An email scanner that opens links before the recipient does counts as an open. Deleting a link stops it working.
- **Visitors:** the portfolio settings show how many people visited the published page in the last 7 and 30 days, their views, and the sites they came from, such as linkedin.com. Counting uses no cookies and stores no IP addresses: each visitor is a short hash of a random salt for the day, the page, the IP address and the browser, and the salt is thrown away after the day. So a visitor counts once a day, and can't be followed from one day to the next. Your own views, search engines, link previews, scripts and link checks don't count. The page still gets the sign-in session cookie every CareerCraft page gets; the counting doesn't use it.

### Your own domain (optional)

CareerCraft has to run somewhere others can reach for anyone to see the page. Once it does, the simplest way to put your page on your own domain, such as `jonaskeller.dev`, is a permanent redirect to its address:

- **At your domain registrar:** most offer "URL forwarding" or "web redirect". Forward the domain (and `www.`) to `https://your-careercraft-address/p/jonas-keller`, as a permanent (301) redirect.
- **With your own web server:** point the domain's DNS at the server, and redirect there. With [Caddy](https://caddyserver.com), which also gets the HTTPS certificate:

  ```
  jonaskeller.dev, www.jonaskeller.dev {
      redir https://your-careercraft-address/p/jonas-keller permanent
  }
  ```

Visitors end up on the CareerCraft address, so links, the photo and the CV work as they do there. Keep the address in the settings the same, or update the redirect when you change it.

## Insights

"Insights" in the menu shows how the search is going, from the applications you sent (those with an applied date on the board):

- **Weekly goal:** set how many applications you want to send a week (1 to 50). The page shows how this week is going ("9 of 12, 3 more to go") and your current and best streaks: weeks in a row, Monday to Sunday, that reached the goal. This week joins the streak once it reaches the goal, and doesn't break it before the week is over. Changing the goal recounts past weeks against the new one.
- **What's working:** plain suggestions from your own results, such as "Letters under 250 words got twice the replies of longer letters", each with the numbers behind it. They compare reply rates in five places: the best CV version against the next best, the best job source against the others, letters under 250 words against longer ones, CVs tailored to a job against general ones (a tailored CV stays tailored after its job post is deleted), and the best letter tone against the others. A suggestion only appears when both groups have at least 3 applications and one has at least 1.5 times the other's reply rate and 15 percentage points more. The biggest difference comes first. These are rules, not AI, so the same data always gives the same suggestions. Letter length is counted on the letter as it is now, so editing a letter after sending it changes its count.
- **Rates:** applications sent, and how many got a reply, an interview and an offer, as a share of those sent. A reply is an email matched to the application, or a move to Interviewing, Offer or Rejected. An interview still counts when a rejection came after it, because the timeline remembers each move.
- **Time to first reply:** the median number of days from applying to the first email back. An email from before the applied date isn't a reply.
- **Applications per week:** a bar chart of the last 12 weeks, Monday to Sunday. Hover or tab to a bar for its number.
- **CV versions:** the same rates for each CV version you recorded as sent. Versions sent at least 3 times are ranked by reply rate, and the top one is marked "Best so far" when it's ahead of the next. Versions sent fewer times are listed after them as "Too few to rank". "What changed" opens the line-by-line comparison of the best version with each other ranked one. A version deleted since keeps its name in the list. In the CV editor, each saved version shows how its applications went: "Sent with 4 applications · 3 replies · 1 interview".
- **Comparisons:** the same rates by where you found the job, job title and the tone of the letter. Names that differ only in case or spaces count as one.

## Accounts

- Sign up with email confirmation, sign in, and reset a forgotten password. The reset form answers the same whether or not an account exists, so it can't be used to find out who has one.
- Two-factor login with an authenticator app, and one-use recovery codes.
- Optional sign-in with Google or GitHub. A Google or GitHub account only links to an existing CareerCraft account when the provider has confirmed the email address, and two-factor login still applies. Someone who signs in only this way can set a password in the settings.
- A list of signed-in devices, and signing out all the others.
- Emails go out in the language the person uses the site in.
- **Your data** in the settings: download everything the account holds as a ZIP, with one JSON file per table plus the photo, CV versions and the documents sent with applications. Passwords, sign-in tokens and session ids are left out. The export follows the database's own keys, so every table whose rows belong to the account is in it, including tables added later.
- **Deleting the account** takes effect at once, after typing the account's email address. It removes the data and files, the customer at Stripe (which ends a subscription), signed-in sessions, API tokens and roles. A workspace the person runs passes to its longest-serving other coach, or is deleted when nobody else coaches in it (its candidates keep their accounts). A coach's notes on someone else's CV, AI use counts and audit entries stay, without the link to the account. Neither a coach in a candidate's account nor an admin signed in as someone can export or delete it.
- **Retention:** a daily job (`careercraft:prune`, 03:00) deletes emails to and from employers after 12 months, the copies of the CV and letter sent with an application 12 months after it was recorded (the application keeps their names), and CV or LinkedIn import drafts after 30 days. The person's own profile, CVs and letters stay until they delete them. The settings page says so.
- **Consent for outside AI:** with the local Ollama, nobody's text leaves CareerCraft. When an admin switches to an outside provider (Anthropic, or an OpenAI-compatible API), no AI request goes out for a person until they allow that provider under "AI and your data" in their settings. AI features explain why and where to allow it. The consent is tied to the provider, and for an OpenAI-compatible API to its address, so a change asks again. It can be withdrawn at any time, and coaches and admins signed in as someone can't give it.
- **Documents encrypted at rest:** profile photos, CV versions (PDF and Word), the copies sent with applications and workspace logos are stored encrypted with the app key (AES-256 with a MAC, as Laravel's `Crypt`), and decrypted only when the app serves them. Downloads get the plain file with its real size and type. Files stored before this are read as they are until `php artisan careercraft:encrypt-files` encrypts them; run it once after updating. Keep `APP_KEY` safe and backed up: without it the documents can't be read, and an old key belongs in `APP_PREVIOUS_KEYS` when it's rotated. Uploads wait unencrypted on the `plain` disk only while they're checked, and admin code batches are written there too.
- **Virus scanning of uploads** (optional): with ClamAV running, every upload (a CV or LinkedIn export to import, a profile photo, a workspace logo, a spoken answer) is scanned before it's used. An infected file is turned away, named and deleted. While scanning is on, a ClamAV that can't be reached means no upload goes through. See [Virus scanning with ClamAV](#virus-scanning-with-clamav-optional).
- **Rate limits:**
  - Every page and Livewire request: 300 a minute per person, or per address before signing in.
  - Forms that check a password or send an email (sign-up, forgotten password, password reset, confirming or changing a password): 10 a minute per form and address.
  - Signing in and two-factor codes: Fortify's own limits.
  - Emails to employers: 30 an hour per person.
  - Tests of a typed-in mail server, for sending and reading together: 6 an hour.
  - Support messages, feedback, invitations and codes keep their own hourly limits, the extension API allows 60 requests a minute, and the data download 3.

## Plans

CareerCraft has three plans, Free, Pro and Lifetime, for running it as a service for others. Limits are **off by default**, so an installation for yourself has none. Set `PLAN_LIMITS=true` in `.env` to turn them on.

| | Free | Pro | Lifetime |
|---|---|---|---|
| AI credits a month | 150 | 2,000 | 2,000 |
| CVs tailored to a job a month | 3 | No limit | No limit |
| Jobs waiting in the apply queue | 5 | 50 | 50 |

- **AI credits:** every AI request uses one. They work alongside the daily token limit an admin can set, and whichever is reached first stops the AI until it starts again.
- **Tailored CVs:** each CV tailored from a job page or the apply queue counts, and deleting one doesn't give it back. A queued job counts from the moment it's queued, because its CV is made in the background; it stops counting if it's skipped or its job post can't be read.
- **Apply queue:** jobs that are queued but not yet approved or skipped.
- Credits and tailored CVs start again on the 1st of each month. When a limit is reached, the page says which one and when it starts again, and the settings show what's used.
- The limits are in `config/plans.php`. To put an account on a plan by hand: `docker compose exec app php artisan careercraft:plan email@example.com pro`.

### Paying (optional)

With Stripe set up (see [Paying with Stripe](#paying-with-stripe-optional)), the plan card in the settings offers **Upgrade to Pro** (monthly) and **Buy Lifetime** (one payment), both through Stripe Checkout:

- **The plan changes when Stripe confirms the payment**, by webhook, not when the person comes back from Checkout. Pro lasts while the subscription is active, including the rest of a cancelled month ("Cancelled: Pro until 11 December 2026"). Lifetime is granted when its payment is confirmed paid, including a bank payment that clears days later.
- **VAT:** Stripe Tax works out VAT from the billing address, which Checkout asks for, and businesses can enter their VAT number.
- **Invoices:** Stripe makes one for every payment. **Billing and invoices** opens Stripe's billing page, where people download invoices, change their card or cancel Pro.
- Someone on Pro cancels it before buying Lifetime, so they're never charged for both.

### Codes

Codes give the Lifetime plan or a discount, for example for a deal on a software marketplace or a newsletter. They come in batches. Each code can be used a set number of times, once per person, and a batch can expire.

```bash
# 500 single-use Lifetime codes that work until the end of 31 January 2027
docker compose exec app php artisan careercraft:codes marketplace-2026 500 --lifetime --expires=2027-01-31
# 20 codes for 20% off the next payment, each usable 50 times
docker compose exec app php artisan careercraft:codes newsletter 20 --percent=20 --uses=50
# Each batch, and how often its codes were redeemed
docker compose exec app php artisan careercraft:code-batches
```

- **The codes** look like `ABCD-EFGH-JKLM`, with no letters or digits that can be mistaken for one another. Each batch is written to `storage/app/plain/codes/<batch>.csv`, ready to upload to a marketplace.
- **Redeeming:** people enter a code under **Have a code?** on the plan card, in any mix of case, spaces or dashes. A link such as `https://your-site/redeem?code=ABCD-EFGH-JKLM` fills it in, and it waits there through signing up or in. Ten tries an hour per person, so codes can't be guessed.
- **A Lifetime code** grants Lifetime at once. A Pro subscription that would charge again is cancelled, so it ends with the month already paid. Someone already on Lifetime keeps the code to pass on.
- **A discount code** needs payments through Stripe. It takes its percentage (1 to 99) off the next payment, either Pro's first month or Lifetime, with one Stripe coupon per batch, shown to the customer as "Discount code". It is used up once Stripe confirms that payment, so an abandoned checkout leaves it for the next one. A person can hold one discount at a time.

## Support

**Support** in the sidebar is where people ask the team a question. They see their questions with their status, read the answers and reply there, and get each answer by email too. They can close a question, and replying opens it again. Each person can send 10 messages an hour, new questions and replies together, so nobody floods the team's inboxes. The team answers in the [admin panel](#admin-panel).

The same page takes **feedback**: an idea, something that isn't working, or something they like. The team reads it in the admin panel but doesn't answer it. Each person can send 5 an hour.

## Workspaces

For career coaches, agencies and university career services. Anyone can start a workspace from **Settings**, and it then gets its own page in the sidebar.

- **Candidates:** the workspace adds the people it helps by name and email.
  - A new address gets a new account that the workspace looks after. Its address stays unconfirmed and it has no password anyone knows, so it gets no emails. The person can take the account over later with **Forgot your password?**.
  - An address that already has an account gets an **invitation** by email instead, saying plainly that the coaches will be able to open the account. They join only by accepting it, signed in with that address. Invitations run out after 7 days, can be withdrawn, and each coach can send 10 an hour.
  - A candidate sees under **Settings** which workspace looks after their account and who its coaches are, and can leave it at any time. A coach can also take a candidate out. Either way the account stays; it just can't be opened from the workspace any more.
- **Coaches:** the person who starts a workspace owns it and invites colleagues as coaches by email, up to its **seats** (3 by default, set per workspace in the admin panel). Invitations not yet answered take a seat. Coaches can do everything with candidates; only the owner invites and removes coaches, and a coach can leave.
- **Coaching notes:** working in a candidate's account, a coach leaves notes on a CV or cover letter, in a panel at the top of its page.
  - A **comment** is about the whole document or one of its texts: the headline, the summary, a job title, a bullet point, or a paragraph of a letter.
  - A **suggestion** is new wording for one text, starting from the current wording. A CV's texts are the profile's, as the CV shows them before tailoring or translation.
  - In their own account, the candidate sees the open notes on the dashboard and on each document. They mark comments done, and accept or reject suggestions.
  - Accepting rewrites the text where it lives: in the career profile, so every CV shows it, or in the letter. A text changed since the suggestion is left alone, and the suggestion stays open.
  - A coach can take back a note that hasn't been answered yet.
- **Shared with the workspace:**
  - **Question bank:** coaches keep up to 100 interview questions on the workspace page. Every candidate of the workspace sees them under **From your coaches** on each application's practice page.
  - **CV templates:** working in a candidate's account, a coach saves a CV's look (template, font, colour, length, text size, spacing, section order and what is hidden) as a workspace template, and gives another candidate's CV that look in one click. Only the look changes, never the content. The workspace page lists the templates, where coaches remove them.
- **Progress report:** one row per candidate with their profile's completeness, CVs, applications that are applied, interviewing or have an offer, open coaching notes, and the last day they used CareerCraft themselves (a coach working in their account doesn't count).
- **Your brand:** the owner uploads the workspace's logo (PNG, JPEG or WebP, up to 1 MB). Its coaches and candidates then see it at the top of every page instead of CareerCraft's. The picture is drawn again as a PNG of at most 480 by 160 pixels, so nothing but the image is kept, and it is only ever sent to the workspace's own people.
- **Trying it out:** `php artisan careercraft:demo-workspace you@example.com` fills your workspace (starting one if needed) with ten fictional candidates, each with a profile, a job, skills and a CV to review. Their addresses use example.com.
- **One workspace each:** a person coaches in one workspace or is a candidate in one. Accounts on the CareerCraft team can't be candidates, and are never opened from a workspace, since they would bring the admin panel with them.
- **Progress:** the workspace page lists the candidates with their headline and how many CVs and applications each has.
- **Working in an account:** **Open** switches into the candidate's account to work in their profile, CVs, letters and applications. A banner says whose account it is, with **Back to the workspace**.
  - The account itself stays the candidate's: settings, password, two-factor login, email confirmation, plan and payments are out of reach, and so are workspaces and invitations. Settings leaves the sidebar.
  - Opening an account and going back both go into the audit log.
  - The coach doesn't count as the candidate being active, or online now.

## Help center and updates

Two public pages, linked in the landing page's menu and at the foot of the app's sidebar:

- **Help center** (`/help`): articles on how CareerCraft works, with a way to ask the team at the end of each.
- **Updates** (`/updates`): what is new, newest first, 20 to a page.

The team writes both in the admin panel, in Markdown, each article or update in English or German. Visitors read their own language, or English while nothing is written in theirs. An article shows once it is published, and an update from its date on, so either can be prepared as a draft. Any HTML in the text is shown as text.

## Admin panel

People on the team get an **Admin panel** link in the sidebar, which opens a [Filament](https://filamentphp.com) panel at `/admin`. It uses the normal sign-in, including two-factor login, and only people with a role get in. The first admin is made from the command line: `php artisan careercraft:admin you@example.com` (`--remove` takes it away).

- **Roles:** each part of the panel needs a permission, and a role is a set of them.
  - **Admin** may do everything, including anything added later, and can't be changed or deleted.
  - **Support** starts with seeing users, signing in as them, reading the audit log and handling support tickets and feedback.
  - Admins can make more roles, or change Support, from these permissions: see users, change plans and roles, sign in as someone, see AI usage and cost, change the AI settings, see the audit log, manage roles, switch parts of the app on and off, see the platform's figures, handle support tickets and feedback, and write help articles and updates.
- **Dashboard figures:**
  - Sign-ups today, in the last 7 and 30 days and in all.
  - People active today and in the last 7 days.
  - How many came with a code.
  - A chart of sign-ups against active people over the last 30 days.
  - Bar charts of people by industry, by target role and by code batch.
  - **Active** means the person used the app that day: one row per person per day, with nothing about what they did, and an admin signed in as someone doesn't count.
  - **Target role** is the first part of the profile headline, so "Backend developer, PHP and Laravel" and "Backend Developer at Elbwerk" both count as "backend developer". The top 10 are shown and the rest grouped.
  - Seen by those with the "see the platform's figures" permission.
- **Online now:** how many people have the app open at this moment, with their names and emails, updated live as they come and go.
  - Every signed-in page joins a [Reverb](https://reverb.laravel.com) presence channel, which shares only account numbers. The names come from the server, and only for those who may see the figures. The first 50 are listed by name.
  - An admin signed in as someone doesn't count as that person.
  - It needs the Reverb server: see [Online now](#online-now-optional). Without it, the card says that live presence is off.
- **Users:** everyone with an account, with their plan (Free, Pro or Lifetime, counting a Stripe subscription), roles, AI credits this month and when they signed up.
  - Search by name or email, and filter by plan or role.
  - Whoever may change plans and roles can do so for others, never for their own roles. Only admins hand out or take away Admin.
- **Support tickets:** the questions people sent from **Support**, those waiting for the team first, filterable by status and by who has them (me or nobody).
  - A ticket's page shows the messages. From there the team replies, gives the ticket to someone on the team, and closes it or opens it again.
  - A ticket waits for the team until someone answers, then for the person, and each new message moves it back. The person gets the answer by email, and a new message from them goes to whoever has the ticket, or to the whole team while nobody does. Someone given a ticket by a colleague is told by email.
  - Giving a ticket to someone and changing its status go into the audit log.
- **Feedback:** what people sent from Support, newest first, filterable by kind and searchable. Delete an item once it has been dealt with. Seen by those who handle support tickets.
- **Help center** and **Updates:** write, publish and delete articles and updates, each in one language. An article's address follows its title until it is set by hand, and it must be unique within its language.
- **AI usage:** requests, tokens in and out, and cost per person, provider and model, for this month, last month or all time. Costs use the token prices set in AI settings when each request was made.
- **Sign in as:** a team member can sign in as someone to see what they see and help them.
  - They confirm their password first, and the link only works from the panel and for 10 minutes.
  - A banner shows whose account it is, with **Back to my account**, even on the email confirmation page.
  - No one on the team can be signed in as, and the confirmed password doesn't carry over to the other account.
- **Audit log:** a read-only list of each sign-in-as, plan change, change to someone's roles, saved or deleted role, switched feature flag, support ticket assignment or status change, and candidate account opened from a workspace. Each entry says who, what, to whom, the details ("Free → Pro") and when, with the IP address, filterable by what and by who.
- **Workspaces:** every workspace with its owner, coaches against seats, and candidates. Whoever may change plans and roles sets a workspace's seats.
- **Feature flags:** parts of the app can be switched for **everyone**, **the team only** (so everyone with a role can try them first) or **nobody**.
  - The parts are Find jobs (with saved searches and their alert emails), the apply queue, portfolios (the editor and the public pages), interview prep, insights and the browser extension (its API and settings card).
  - A part that is off leaves the menu and the links to it, its pages and the extension's API answer "not found", and job alerts wait until it is back on.
  - Each switch applies at once and goes into the audit log.
  - The flags use [Laravel Pennant](https://laravel.com/docs/pennant): `Feature::active('insights')`, `@feature('insights')` and its route middleware.
- **How the app is running:** [Laravel Pulse](https://pulse.laravel.com) at `/pulse`, for admins and roles with that permission. It shows the server's CPU, memory and disk (from the `pulse` container), the busiest users, queues, slow requests, queries, jobs and outgoing requests, cache hits and exceptions. Pulse keeps 7 days of figures and records no request contents, only addresses, timings and user ids.
- **Alerts:** admins, and roles that may see how the app is running, get an email when something goes wrong, each kind at most once an hour. The scheduler checks every 5 minutes for jobs that failed in the last hour, more than 100 jobs waiting, a queue worker that hasn't run a job for 15 minutes, a latest backup older than 26 hours (or none), and Reverb out of reach while it's in use. An error the app reports is emailed as it happens, with its class, place and message, once an hour for each place. Alerts go straight out, not through the queue, so they arrive while it is down; they need the database and mail. Run the check by hand with `php artisan careercraft:check-health`.

## Logo

The logo is a C with a spark, next to the name. Its source is `public/favicon.svg`, and the header draws the same mark from `resources/views/components/logo-mark.blade.php`. In a workspace with its own logo, coaches and candidates see that logo instead.

- **Browser and phone icons:** `favicon.svg`, `favicon.ico` (16, 32 and 48 pixels) and `apple-touch-icon.png` (180 pixels) in `public/`.
- **Emails:** every email starts with the mark (`public/mail-logo.png`, as mail clients don't show SVG) and the name as text, so the name still reads when images are blocked. The image loads from `APP_URL`, so recipients see it only when that address is reachable for them. The header is `resources/views/vendor/mail/html/header.blade.php`.
- **Printed pages:** the app's own pages, such as the company brief and the progress report, print with the logo at the top (only the logo row of the sidebar is printed). CVs and cover letters never carry it: they are the candidate's own documents.
- **Shared links:** every page carries Open Graph and Twitter card tags, so a link pasted into a chat or social network shows `public/social-preview.png` (1200 × 630) with the page's title.

## Stack

| Part | Choice |
|---|---|
| Backend | PHP 8.5, Laravel 13 |
| Interface | Livewire 4, Alpine.js, Tailwind CSS 4, Vite 8 |
| Data | PostgreSQL 18, Redis 8 |
| Email in development | Mailpit, and GreenMail as a demo mailbox |
| Reading mailboxes | ImapEngine (IMAP) |
| PDF | Gotenberg (headless Chromium), PhpWord for Word files |
| Accounts | Laravel Fortify, Laravel Socialite |
| AI | Laravel AI SDK: Ollama (free, local) by default, or Claude or an OpenAI-compatible API |
| Quality | Pest 5, Larastan 3 at the strictest level, Pint |

Everything runs in Docker, so PHP doesn't need to be installed on your machine.

## Run it

You need Docker. On Windows, clone the project inside WSL2 (for example into your Ubuntu home folder) and run the commands there, as Laravel recommends: Docker reads files on a Windows drive so slowly that every page takes seconds, and edits don't reload the page.

```bash
cp .env.example .env
docker compose run --rm app composer install
docker compose run --rm app php artisan key:generate
docker compose run --rm app php artisan migrate
docker compose up
```

| Address | What |
|---|---|
| http://localhost:8000 | The app |
| http://localhost:8025 | Mailpit, which catches every email the app sends |
| (inside Docker only) | Gotenberg, which makes the PDFs |
| (inside Docker only) | GreenMail, a demo mailbox for trying replies (IMAP on port 3143) |
| localhost:5433 | PostgreSQL, for a database tool (user and password `careercraft`) |

The first `docker compose up` installs the frontend packages, which takes a minute.

### AI

By default the AI runs on [Ollama](https://ollama.com) on your machine, outside Docker, for free. Install it, then download the model once:

```bash
ollama pull qwen3.5:9b
```

A CV takes about 10 to 30 seconds on a laptop with a graphics card. `OLLAMA_URL` and `OLLAMA_MODEL` in `.env` change where Ollama runs and which model it uses. LinkedIn import and everything else work without it.

Models tested with CareerCraft's prompts and its fact guard suite (`vendor/bin/pest tests/Live`). Pick by your graphics card's memory (on Windows: Task Manager → Performance → GPU; with NVIDIA: `nvidia-smi`; on a Mac with Apple silicon, its memory):

| Memory | Model | Download | Notes |
|---|---|---|---|
| 8 GB or more | `qwen3.5:9b` (default) | 6.6 GB | The most complete job reading and the best German. |
| 6 GB | `qwen2.5:7b` | 4.7 GB | The fastest. Weaker German, and misses skills a post names as alternatives. |
| 10 GB or more | `gemma4:12b` | 8 GB | Passes the fact guard suite, but writes mixed German and English when tailoring a CV. |

Without a graphics card, Ollama runs on the processor, much more slowly. A model's first request after a while takes extra seconds while it loads.

To change the AI, make your account an admin and open **AI settings** in the sidebar (`/admin/ai`):

```bash
docker compose exec app php artisan careercraft:admin you@example.com
```

There you choose Ollama, Claude or any OpenAI-compatible API, the model, a timeout, a daily token allowance per person and token prices, and send a test that streams the answer. Keys for paid providers go in `.env` (`ANTHROPIC_API_KEY`, `OPENAI_COMPATIBLE_API_KEY`) and are never stored in the database. Every AI request is recorded with its tokens and cost, by person and by model.

### Spoken answers with Whisper (optional)

Spoken answers in mock interviews work without setup through the browser's speech recognition. To keep the audio on your machine instead, run [speaches](https://speaches.ai), a free Whisper server with the OpenAI API, and download a model once:

```bash
docker run -d --name speaches -p 8001:8000 -v speaches-hf:/home/ubuntu/.cache/huggingface ghcr.io/speaches-ai/speaches:latest-cpu
curl -X POST http://localhost:8001/v1/models/Systran/faster-whisper-small
```

Then, in **AI settings**, set the address of the Whisper server to `http://host.docker.internal:8001/v1` and the model to `Systran/faster-whisper-small`. Any other Whisper server with the OpenAI API works the same way. The small model understands English and German; a larger one, such as `Systran/faster-whisper-medium`, mishears fewer words but is slower.

### Sign in with Google or GitHub (optional)

The buttons appear once you add your own app keys to `.env`: `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET`, or `GITHUB_CLIENT_ID` and `GITHUB_CLIENT_SECRET`. Set the callback URL in the provider's settings to `http://localhost:8000/auth/google/callback` or `http://localhost:8000/auth/github/callback`.

### Send and read with Gmail (optional)

The same Google keys let candidates send applications through their Gmail and read employers' replies in it. In the Google Cloud project behind those keys:

1. Enable the Gmail API.
2. Add `http://localhost:8000/settings/mail/gmail/callback` (sending) and `http://localhost:8000/settings/mailbox/gmail/callback` (replies) as authorised redirect URIs.
3. Add the `https://www.googleapis.com/auth/gmail.send` and `https://www.googleapis.com/auth/gmail.readonly` scopes to the OAuth consent screen. `gmail.send` is a sensitive scope and `gmail.readonly` a restricted one: while the app is in testing, only the test users you list can connect, and Google reviews the app before anyone else can.

### Send and read with Outlook (optional)

Register a free app in the [Microsoft Entra admin center](https://entra.microsoft.com) (App registrations → New registration):

1. Supported account types: accounts in any organizational directory and personal Microsoft accounts.
2. Redirect URIs: platform Web, `http://localhost:8000/settings/mail/outlook/callback` (sending) and `http://localhost:8000/settings/mailbox/outlook/callback` (replies).
3. API permissions: Microsoft Graph, delegated, `Mail.Send`, `Mail.Read`, `User.Read` and `offline_access`.
4. Certificates & secrets: a new client secret.

Then set `MICROSOFT_CLIENT_ID` (the application ID) and `MICROSOFT_CLIENT_SECRET` (the secret's value) in `.env`. `MICROSOFT_TENANT` defaults to `common`, for personal and work accounts alike.

### Paying with Stripe (optional)

Payments run on your own [Stripe](https://stripe.com) account. A Stripe account is free, and in test mode no money moves. Without these settings, paying is hidden.

1. In the Stripe Dashboard, stay in **test mode**.
2. **Product catalog:** add a product for Pro with a recurring monthly price, and one for Lifetime with a one-off price. Copy each price's ID (`price_…`).
3. **Settings → Tax:** add your business address and turn on automatic tax, so Checkout adds VAT. Stripe only charges tax where you add a tax registration, such as Germany.
4. **Settings → Billing → Customer portal:** save the settings, with invoice history and cancelling turned on.
5. **Developers → API keys:** copy the secret key (`sk_test_…`).
6. In `.env`, set `PLAN_LIMITS=true`, `STRIPE_SECRET`, `STRIPE_PRICE_PRO` and `STRIPE_PRICE_LIFETIME`. Keep `.env` out of Git.
7. **Webhooks:** Stripe has to reach `/stripe/webhook` to confirm payments. Locally, forward them with the [Stripe CLI](https://docs.stripe.com/stripe-cli), which also runs in Docker. Next to `docker compose up`, it joins the app's network and forwards the events CareerCraft uses:

   ```bash
   docker run -d --name careercraft-stripe --network career-craft_default -e STRIPE_API_KEY=sk_test_… stripe/stripe-cli listen \
     --events checkout.session.completed,checkout.session.async_payment_succeeded,customer.subscription.created,customer.subscription.updated,customer.subscription.deleted,customer.updated,customer.deleted,invoice.payment_action_required,invoice.payment_succeeded \
     --forward-to http://app:8000/stripe/webhook
   docker run --rm -e STRIPE_API_KEY=sk_test_… stripe/stripe-cli listen --print-secret
   ```

   The second command prints the signing secret (`whsec_…`): set it as `STRIPE_WEBHOOK_SECRET`. `docker logs careercraft-stripe` shows each event as it arrives, and `docker rm -f careercraft-stripe` stops it. On a server, `docker compose exec app php artisan cashier:webhook` creates the webhook in Stripe instead, and the Dashboard shows its secret.

   Paying only shows once the signing secret is set, and until then `/stripe/webhook` refuses every request, so nobody can post a made-up payment.

Pay with the test card `4242 4242 4242 4242`, any future date and any CVC.

### Virus scanning with ClamAV (optional)

1. Run `docker compose --profile scan up -d`. ClamAV downloads its virus signatures on the first start, which takes a few minutes, and keeps them up to date. It needs about 1.5 GB of memory.
2. Set `CLAMAV_HOST=clamav` in `.env` and run `docker compose restart app queue`.

To check it, upload the [EICAR test file](https://www.eicar.org/download-anti-malware-testfile/) as a CV: it's turned away as `Eicar-Test-Signature`. Without `CLAMAV_HOST`, uploads aren't scanned.

### Online now (optional)

"Online now" on the admin dashboard runs on [Laravel Reverb](https://reverb.laravel.com), a WebSocket server that comes with the app and runs in its own container. Nothing leaves your machine.

1. In `.env`, set `BROADCAST_CONNECTION=reverb` and fill in `REVERB_APP_ID`, `REVERB_APP_KEY` and `REVERB_APP_SECRET` with any random letters and digits, such as the output of `openssl rand -hex 16`. Keep `.env` out of Git.
2. Start the server with the rest: `docker compose --profile realtime up -d`.
3. Restart the app and Vite so they pick up the settings: `docker compose restart app vite`.

The app reaches the server as `reverb:8080` and the browser as `localhost:8080`; on a server, point the `VITE_REVERB_*` settings at its public address and use `https`.

### Logs and figures in Grafana (optional)

A [Grafana](https://grafana.com/oss/grafana/) dashboard with the app's figures and logs, all on your machine:

1. Run `docker compose --profile monitoring up -d`. This starts Grafana, [Loki](https://grafana.com/oss/loki/), which stores the logs for 7 days, and [Alloy](https://grafana.com/oss/alloy/), which sends `storage/logs` to Loki.
2. Open http://localhost:3000 and sign in as `admin` with the password `admin`. Grafana asks you to choose a new password, and then opens the CareerCraft dashboard.

The dashboard shows:
- requests by signed-in people
- slow requests, slow queries and errors
- the queue: queued, done and failed
- failed jobs in the last 24 hours
- CPU and memory
- log messages by level, and the log itself, filterable by level

The figures come from what Pulse keeps in the database (7 days), so the `pulse` container must be running for CPU and memory. Grafana signs in to the database with the app's local login and is reachable only from your machine. On a server, give it a read-only database user. The test suite's own log messages are left out.

### Load test (optional)

A [k6](https://k6.io) script has signed-in people browse the main pages at the same time. Each person signs in once with a fictional account of their own, then opens dashboard, applications, CVs, jobs, discover, insights, profile and settings, pausing a second between pages:

```bash
docker compose exec app php artisan careercraft:load-test-users 20
docker compose run --rm k6 run /scripts/browse.js
docker compose exec app php artisan careercraft:load-test-users --remove
```

Set more people with `-e USERS=100` (and make that many accounts first). The run fails when more than 1% of requests fail, or the slowest 5% of pages take over 1.5 seconds. `--remove` deletes the accounts with their sessions and Pulse's figures about them. The command refuses to run in production.

On the development setup (`php artisan serve` with 4 workers, on a laptop):

| People | Requests | Failed | Typical page | 95% of pages within |
|---|---|---|---|---|
| 20 | 1,636 | 0 | 85 ms | 118 ms |
| 100 | 5,124 | 0 | 761 ms | 1.4 s |

At 100 people the 4 workers are the limit, at about 46 requests a second; a production server with PHP-FPM or Octane and more workers goes further.

### Backups

The scheduler backs up the database and every stored document at 02:00 each day, into `storage/app/backups`, and keeps the latest 14. To make one now:

```bash
docker compose exec app php artisan careercraft:backup
```

A backup is one ZIP file encrypted with AES-256 under `APP_KEY`, and the documents in it stay encrypted with that key too, so only an app with the same `APP_KEY` can restore it. Keep a copy of `APP_KEY` somewhere safe that isn't next to the backups, and copy the backups off the machine.

To restore one, which replaces every account, document and setting:

```bash
docker compose exec app php artisan careercraft:restore storage/app/backups/careercraft-2026-12-04-020000.zip
```

The database is restored in a single transaction, so a restore that fails leaves it as it was. Restore into the same version of the app the backup came from.

## Checks

The same checks run in CI on every pull request:

```bash
docker compose run --rm app vendor/bin/pest               # tests, browser tests included
docker compose run --rm app vendor/bin/phpstan analyse    # static analysis
docker compose run --rm app vendor/bin/pint --test        # code style
docker compose run --rm app composer audit                # known security holes in PHP packages
docker compose run --rm vite npm audit --omit=dev         # and in the frontend's packages
docker run --rm -v "$PWD:/repo" zricethezav/gitleaks:v8.30.1 git /repo --redact   # keys or passwords in any commit
```

Static analysis runs at Larastan's strictest level (`max`). CI fails on any known hole in a PHP package, on a high or critical one in a frontend package, and on any secret found in the history.

Tests use their own database, `careercraft_test`, so they never touch your development data.

The browser tests in `tests/Browser` use [Pest's browser testing](https://pestphp.com/docs/browser-testing) with Chromium. They cover signing up, confirming the email, making a CV and taking a job from saved through applied and interviewing to an offer, and check the public pages for JavaScript errors. Before the first run, build the frontend and download Chromium (into `.playwright`, which Git ignores):

```bash
docker compose exec vite npm run build
docker compose run --rm app npx playwright install chromium
```

A failing browser test saves a screenshot in `tests/Browser/Screenshots`.

`tests/Feature/PerformanceBudgetTest.php` holds the performance budget for pages:
- **Database queries:** each main page has a maximum, measured for an account with plenty in it. Adding more applications, CVs, letters and jobs must not add queries, which catches a query per row.
- **CSS and JavaScript:** what every page loads has a maximum size, gzipped: 12 KB of CSS and 5 KB of JavaScript, plus 30 KB for "Online now" when Reverb is set up.

A page over budget fails the tests with what it measured. Raise a budget only when the extra work is worth it.

## Languages

Every screen and email is in English and German. Text is written in English inside `__()`, and `lang/de.json` holds the German. Validation and sign-in messages are in `lang/de/*.php`. A test fails when a text has no German, when German is no longer used, when a `:placeholder` differs between the two, or when a German language file is missing a message.

The app follows the browser's language until someone picks one from the header.

## Releases

Every merged pull request is tagged and released automatically: a patch release by default, a minor release with the `release:minor` label, and none with `skip-release`.

## License

[MIT](LICENSE)
