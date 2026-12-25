# CVs and cover letters

From one profile to a CV and a letter for each job, with nothing in them that you did not do.

## CV builder

![The CV builder with the German Lebenslauf and its live A4 preview](screenshots/2-cv-builder.webp)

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

![Job analysis: the required skills found in the profile, and a calculated match](screenshots/1-job-analysis.webp)

Paste a job post, or its web address, under **Jobs**. In the background, the AI reads the role, company, location, work mode (on site, hybrid, remote), seniority and the required and nice-to-have skills, in English or German.

- **Only what the post says:** a skill, title, company or place the AI names but the post doesn't is dropped. The post's language is worked out from its text.
- **Linked posts:** many job boards describe a post as structured data (schema.org `JobPosting`), which is used first; otherwise the page's text. Pages built in the browser can't be read, so paste those. Only public web pages are opened: no private or internal addresses, and every redirect is checked.
- **Your match, calculated:** each skill is looked up in your skills and languages, then in the rest of your profile, with common other names treated as the same (Postgres and PostgreSQL, Deutsch and German, REST-APIs and REST API). Required skills count three times as much as nice-to-have ones. The page shows which skills you have, where they were found, and which are missing, and the score updates as your profile changes.

### Tailored CV

From a job post, pick one of your CVs and choose **Tailor this CV**. CareerCraft makes a copy for that job, and the AI rewords its summary and the bullet points of your three latest jobs, in the CV's language, to bring forward what fits. Each suggestion appears on the CV page as a diff to accept or reject.

- **Nothing new added:** the AI only gets the job's skills you already have, and every suggestion goes through the [fact guard](career-profile.md#fact-guard). A flagged suggestion is accepted only once you confirm it.
- **Your profile stays as it is:** accepted changes show on the tailored CV only, and only while your profile still has the text they reword.
- **What the job asks for first:** in a tailored CV, your skills and bullet points that name one of the job's skills come first.
- **Before and after:** the match score for what this CV shows, before and after its changes. As nothing new may be added, it rises only when a change brings up a skill the CV didn't show yet.

### Cover letters

![A cover letter in DIN 5008 layout, next to its editor](screenshots/3-cover-letter.webp)

From a job post, choose **Write the letter**: in English or German (Anschreiben), formal, warm or confident, short or standard, and optionally with one of your CVs. The AI writes the subject and body from the job and your profile. You edit the address block, the person to greet, the subject and the text, with a live preview.

- **Fact guard on every paragraph:** the AI only gets the job's title, company and the skills you already have, never the post's full text, so it has no missing skill to claim. Anything your profile doesn't state is flagged, and the PDF can be made only once each flag is confirmed or taken out of the letter.
- **DIN 5008 layout:** the address field where a window envelope expects it, place and date, subject, greeting and closing in the letter's language, and "Anlage: Lebenslauf" when a CV goes with it. The letter takes its font and colour from that CV.
- **One PDF to send:** download the letter alone, or the letter followed by its CV as one file.

### LinkedIn

At the end of the career profile, **Suggest a headline and About** writes both from your profile, in English or German, within LinkedIn's limits. The fact guard checks the headline and every paragraph of the About; a flagged one can be copied only once you confirm it. You paste them into LinkedIn yourself: CareerCraft never signs in to LinkedIn.
