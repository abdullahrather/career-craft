<?php

declare(strict_types=1);

namespace App\Workspaces;

use App\Models\Resume;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\DB;

/**
 * Ten fictional candidates for a coach to try a workspace with: each with a profile, a job,
 * skills and a CV to review. People, companies and places are made up; the addresses use
 * example.com, so nothing can reach anyone.
 */
final class DemoWorkspace
{
    /** @var list<array{string, string, string, string, string, string, list<string>, list<string>}> name, headline, city, summary, job title, employer, achievements, skills */
    private const array CANDIDATES = [
        ['Lena Fischer', 'Backend developer, PHP and Laravel', 'Hamburg', 'Backend developer with five years of PHP who likes clean APIs and fast queues.', 'Senior developer', 'Nordlicht Logistik', ['Cut order processing time by 40% with a new queue design', 'Led the move of four services to Laravel and PostgreSQL'], ['PHP', 'Laravel', 'PostgreSQL']],
        ['Jonas Weber', 'Frontend developer, React and TypeScript', 'Berlin', 'Frontend developer who builds accessible interfaces people enjoy using.', 'Frontend developer', 'Spreeblick Media', ['Rebuilt the checkout in React, raising conversion by 12%', 'Brought the main app to WCAG 2.1 AA'], ['React', 'TypeScript', 'CSS']],
        ['Mira Schulz', 'Data analyst, SQL and Python', 'Köln', 'Analyst who turns messy data into decisions for sales and marketing teams.', 'Data analyst', 'Rheinwerk Handel', ['Built the weekly sales dashboard used by 30 managers', 'Saved 6 hours a week by automating reports in Python'], ['SQL', 'Python', 'Power BI']],
        ['Tom Becker', 'Project manager, IT and agile', 'München', 'Project manager who keeps software projects on time and teams talking.', 'IT project manager', 'Isarbrücke Versicherung', ['Delivered a €1.2m CRM rollout on time and on budget', 'Introduced Scrum in three teams'], ['Scrum', 'Jira', 'Stakeholder management']],
        ['Sara Hoffmann', 'UX designer, research and prototyping', 'Leipzig', 'Designer who starts with research and tests every idea with real users.', 'UX designer', 'Auenland Studio', ['Ran 40 user interviews for a banking app redesign', 'Cut support tickets by 25% with a clearer onboarding'], ['Figma', 'User research', 'Prototyping']],
        ['Felix Wagner', 'DevOps engineer, Kubernetes and AWS', 'Frankfurt', 'DevOps engineer who makes deployments boring and outages rare.', 'DevOps engineer', 'Mainufer Payments', ['Moved 20 services to Kubernetes with no downtime', 'Cut cloud costs by 30% with right-sized clusters'], ['Kubernetes', 'AWS', 'Terraform']],
        ['Anna Richter', 'Marketing manager, B2B and content', 'Stuttgart', 'Marketer who grows B2B pipelines with content buyers actually read.', 'Marketing manager', 'Neckartal Maschinenbau', ['Doubled inbound leads in a year with a content programme', 'Launched the company newsletter, now read by 8k customers'], ['Content marketing', 'SEO', 'HubSpot']],
        ['David Klein', 'Junior developer, Java', 'Dresden', 'Recent graduate and Java developer, keen to learn from a strong team.', 'Working student, software development', 'Elbtal Software', ['Wrote the test suite for the billing module', 'Fixed 50+ bugs in a Spring Boot service'], ['Java', 'Spring Boot', 'Git']],
        ['Laura Neumann', 'HR business partner', 'Düsseldorf', 'HR partner who helps managers hire well and keep good people.', 'HR business partner', 'Königsallee Retail', ['Cut time to hire from 60 to 35 days', 'Set up the onboarding programme for 200 new staff a year'], ['Recruiting', 'Employee relations', 'German labour law']],
        ['Paul Zimmermann', 'Customer success manager, SaaS', 'Hannover', 'Customer success manager who turns new customers into long-term fans.', 'Customer success manager', 'Leinepark Software', ['Raised renewal rate from 82% to 91%', 'Looked after 60 accounts worth €2m a year'], ['Customer success', 'Salesforce', 'Onboarding']],
    ];

    /**
     * Fills $owner's workspace with the candidates, starting one if they have none. Candidates
     * whose address is taken already are left out. Returns how many were added.
     */
    public static function fill(User $owner): int
    {
        $workspace = Coaching::workspaceOf($owner) ?? Workspace::start($owner, 'Demo coaching');
        $added = 0;

        foreach (self::CANDIDATES as $index => [$name, $headline, $city, $summary, $title, $employer, $achievements, $skills]) {
            $email = 'demo-candidate-'.($index + 1).'@example.com';
            if (User::query()->where('email', $email)->exists()) {
                continue;
            }

            DB::transaction(function () use ($workspace, $owner, $name, $email, $headline, $city, $summary, $title, $employer, $achievements, $skills): void {
                $candidate = $workspace->addCandidate($name, $email, $owner->locale ?? 'en');
                $profile = $candidate->careerProfile();
                $profile->update(['headline' => $headline, 'summary' => $summary, 'city' => $city, 'country' => 'DE']);
                $profile->experiences()->create([
                    'title' => $title,
                    'employer' => $employer,
                    'city' => $city,
                    'country' => 'DE',
                    'starts_on' => now()->subYears(3)->startOfMonth(),
                    'achievements' => $achievements,
                    'position' => 1,
                ]);
                foreach ($skills as $position => $skill) {
                    $profile->skills()->create(['name' => $skill, 'level' => 4, 'position' => $position + 1]);
                }
                $candidate->resumes()->create(['name' => 'CV', 'language' => 'en', 'template' => 'modern', 'settings' => Resume::defaults('modern')]);
            });
            $added++;
        }

        return $added;
    }
}
