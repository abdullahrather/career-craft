# Portfolio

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
