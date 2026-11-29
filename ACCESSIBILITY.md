# Accessibility

CareerCraft should be usable by everyone looking for work, including people who use a keyboard, a screen reader, zoom or high contrast. This page says what the app does, what it doesn't do yet, and how to report a barrier.

## What the app does

- **Structure:** pages use headings, landmarks and lists, and form fields have visible labels, with errors announced as alerts.
- **Keyboard:** every action is a real link or button. Buttons show a visible outline when they get keyboard focus, and charts can be stepped through with Tab.
- **Charts:** the weekly bar chart gives each bar a text label, such as "Week of 23 Nov: 9 applications". Numbers are also written out next to the visuals.
- **Display:** light and dark modes, layouts that work at phone width without scrolling sideways, and text that can be zoomed.
- **Language:** every screen and email is in English and German, and pages state their language for screen readers.
- **Documents:** CVs and cover letters download as PDFs with real text, so screen readers and applicant tracking systems can read them. Every CV version is checked for this.

## Supported environments

Current versions of Chrome, Edge, Firefox and Safari, on desktop and phone.

## Known limitations

- The app hasn't been tested with screen readers (NVDA, JAWS, VoiceOver, TalkBack) or audited against WCAG 2.2 yet.
- The CV editor's live preview is drawn as images, so a screen reader can't read it. The downloaded PDF is the accessible version of the same CV.
- The public portfolio page and the browser extension have had the least accessibility checking.

## Reporting a barrier

Open an issue with the bug report form, and start the title with "Accessibility:". Say which page, what you were trying to do, and which browser and assistive technology you use. Barriers that stop someone from finishing a task are fixed first.
