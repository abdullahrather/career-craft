# Workspaces

For career coaches, agencies and university career services. Anyone can start a workspace from **Settings**, and it then gets its own page in the sidebar.

![A coach's workspace with the candidates it looks after](screenshots/6-workspace.webp)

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
