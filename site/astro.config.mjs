import starlight from "@astrojs/starlight";
import { defineConfig } from "astro/config";

export default defineConfig({
  site: "https://careercraft.abdullahrather.com",
  trailingSlash: "always",
  integrations: [
    starlight({
      title: "CareerCraft Docs",
      logo: { src: "../public/favicon.svg" },
      favicon: "/favicon.svg",
      social: [{ icon: "github", label: "GitHub", href: "https://github.com/abdullahrather/career-craft" }],
      customCss: ["@fontsource-variable/instrument-sans", "@fontsource-variable/fraunces", "./src/styles/theme.css"],
      components: { Hero: "./src/components/Hero.astro" },
      credits: false,
      head: [
        { tag: "meta", attrs: { property: "og:image", content: "https://careercraft.abdullahrather.com/preview.png" } },
        { tag: "meta", attrs: { name: "twitter:card", content: "summary_large_image" } },
      ],
      sidebar: [
        { label: "Start", items: ["run-locally", "optional-services"] },
        { label: "Looking for a job", items: ["career-profile", "cvs-and-letters", "finding-jobs", "applications", "portfolio"] },
        { label: "Running it for others", items: ["workspaces", "accounts", "plans", "admin"] },
        { label: "Behind it", items: ["operations", "development"] },
      ],
    }),
  ],
});
