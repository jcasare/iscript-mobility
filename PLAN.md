# Automotive CRM, Fleet Operations & Mobility Intelligence Platform

## Executive Vision

Build a unified enterprise platform that manages the complete lifecycle of:

- Customer Acquisition
- Vehicle Inventory
- Fleet Operations
- Work & Pay Programs
- Vehicle Sales
- Leasing
- Rentals
- Financial Accounting
- Payment Collection
- Compliance & Documentation
- Business Intelligence
- Predictive Decision Support

The system must not be designed exclusively for Work & Pay operations.

Instead, it must function as a mobility operating system capable of supporting future expansion into:

- Fleet Financing
- Commercial Transportation
- Vehicle Leasing
- Corporate Fleet Management
- Logistics Services
- EV Mobility Programs
- Insurance Partnerships
- Asset Financing

The long-term goal is to create a data-driven platform that not only manages operations but also provides strategic recommendations for inventory acquisition, risk management, and business growth.

---

# Core Technology Stack

## Backend

Laravel 12

Responsibilities:

- Business Logic
- Authentication
- Authorization
- Validation
- Billing
- Reporting
- Workflow Automation

---

## Frontend

Vue 3

Responsibilities:

- Dashboards
- Data Tables
- Forms
- Reporting Interfaces

---

## Integration Layer

Inertia.js

Rules:

- No REST API architecture
- No separate frontend deployment
- No JWT authentication
- No microservices

Laravel Controllers must directly render Vue pages using Inertia.

---

## Database

PostgreSQL

Reasons:

- Strong relational integrity
- Excellent analytics capabilities
- JSON support for extensible business models
- Future reporting requirements

---

## Storage

Cloudflare R2

Used for:

- KYC Documents
- Contracts
- Vehicle Documents
- Insurance Documents
- Images
- Compliance Records

---

# Access Control & Permissions

Authorisation is enforced via Spatie laravel-permission with a fixed permission catalogue and an admin-editable role → permissions matrix at `/staff/roles`. Roles are buckets; permissions are the actual capability check. Routes are gated by `permission:X` middleware, never by `role:Y`.

## Principle of Least Privilege (PoLP) — project-wide rule

Every feature must follow these rules:

1. **Declare permissions upfront.** When adding any internal route or write action, define the permission slug (`resource.action`) before writing the controller. Add it to `RolesAndPermissionsSeeder::PERMISSIONS`.
2. **Default to deny.** A new permission is not attached to any role by seed unless that role's job description requires it. Admin can grant it from the matrix UI at runtime.
3. **Use `permission:` middleware, never `role:`.** The matrix UI is the single source of truth for what each role can do; hard-coding role checks defeats it.
4. **Use `can()` in Vue.** Frontend visibility checks go through `lib/permissions.ts::can(user, perm)`. Never branch on `user.roles.includes('admin')` in components.
5. **Super admin is the only role allowed to bypass.** Implemented once via `Gate::before` in `AppServiceProvider`. Impersonation is also super_admin only and gated inside the controller, not via permissions.
6. **Document every new permission in the feature's PR.** The permission catalogue + default mapping is part of the feature spec, not an afterthought.

## Roles

The seeded roles correspond to real job functions. Each user has exactly one role; capabilities are derived entirely from the role's permission set.

- `super_admin` — bypass everything via Gate::before. Sole holder of `roles.manage` and impersonation. Used by the operator/founder.
- `admin` — operational top. Manages staff, leads, vehicles, bug triage. Cannot edit the role-permissions matrix and does not get exports by default.
- `manager` — pipeline owner. Drives leads through the funnel. Gets `leads.export` for reporting. No staff visibility, no vehicle writes.
- `agent` — front-line intake. Creates leads and moves them early in the funnel. No exports, no staff visibility, no vehicle writes.
- `finance` — reads lead financial profile + price sheets, runs `leads.export` for accounting. Strictly read-only on the operational side.
- `fleet_ops` — owns the physical fleet only. No lead visibility (PII out of scope).
- `stakeholder` — executive / investor visibility. Pure read on dashboard, leads, vehicles. No interaction.

## Permission catalogue (current)

Tracked in `RolesAndPermissionsSeeder::PERMISSIONS`. When this list grows, the matrix UI surfaces the new permission as a row, default-deny until granted.

```text
dashboard.view
leads.view
leads.create
leads.update_status
leads.export
vehicles.view
vehicles.manage
staff.view
staff.manage
bug_reports.view
bug_reports.manage
roles.manage
```

---

# Domain Architecture

## Domain A: CRM & Customer Lifecycle

### Lead Management

Capture and manage:

- Work & Pay Applicants
- Buyers
- Renters
- Fleet Customers

Lead statuses:

```text
new
contacted
interview
qualified
rejected
converted
```

---

### Customer Accounts

Approved leads become Accounts.

One account may hold multiple roles:

- Driver
- Buyer
- Guarantor
- Fleet Manager
- Corporate Customer

Customer profiles should remain flexible and extensible.

---

# Domain B: Vehicle & Asset Management

Vehicles are independent assets.

Vehicle statuses:

```text
available
reserved
assigned
maintenance
sold
inactive
```

Vehicle data:

- VIN
- Registration Number
- Engine Number
- Chassis Number
- Make
- Model
- Year
- Fuel Type
- Acquisition Cost
- Registration Cost
- Insurance Cost
- Current Valuation

---

# Domain C: Contract Management

A Contract links:

- Customer
- Vehicle
- Financial Terms

Supported contract types:

### Work & Pay

Example:

- Deposit
- Weekly Installment
- Duration
- Ownership Transfer Rules

### Outright Purchase

Example:

- Vehicle Price
- Deposit
- Balance

### Fleet Lease

Example:

- Vehicle Count
- Monthly Billing
- Contract Period

### Rental

Example:

- Daily
- Weekly
- Monthly

Contracts must use a flexible architecture and never rely on hardcoded business assumptions.

---

# Domain D: Financial Ledger & Billing Engine

All financial activity must pass through a centralized ledger.

Transaction Types:

```text
invoice
payment
adjustment
refund
penalty
discount
```

Ledger Types:

```text
debit
credit
```

Rules:

- Never store calculated balances
- Derive balances from ledger entries
- Maintain complete audit history

---

# Domain E: Compliance & Document Vault

Centralized document management.

Examples:

- Ghana Card
- Driver's License
- Passport
- Utility Bill
- Vehicle Documents
- Contracts

Storage:

Cloudflare R2

Metadata:

PostgreSQL

---

# Domain F: Fleet Operations

Track operational performance.

Examples:

- Vehicle Assignment
- Driver Assignment
- GPS Tracking Integration
- Vehicle Utilization
- Maintenance Scheduling
- Downtime Monitoring

Future integrations:

- Jimi IoT
- Teltonika
- Queclink
- Other Telematics Providers

---

# Domain G: Business Intelligence & Analytics

This domain transforms operational data into business decisions.

---

## Inventory Intelligence

Questions:

- Which vehicles are most requested?
- Which vehicles generate the highest ROI?
- Which vehicles are easiest to finance?
- Which vehicles experience the lowest default rates?

Outputs:

- Vehicle Demand Rankings
- Import Recommendations
- Stock Replenishment Suggestions

---

## Customer Intelligence

Questions:

- Who are high-risk customers?
- Who consistently pays on time?
- Which customer segments perform best?

Outputs:

- Customer Risk Scores
- Loyalty Ratings
- Upgrade Eligibility

---

## Regional Intelligence

Questions:

- Which regions generate the most applications?
- Which regions generate the most revenue?

Outputs:

- Regional Demand Maps
- Market Expansion Recommendations

---

## Contract Intelligence

Questions:

- Which contract models are most profitable?
- Which financing structures perform best?

Outputs:

- Contract Performance Reports
- Default Trend Analysis

---

## Fleet Intelligence

Questions:

- Which vehicles generate the highest profit?
- Which vehicles incur excessive maintenance costs?

Outputs:

- Fleet ROI Reports
- Replacement Recommendations

---

# Domain H: AI Decision Support Layer

Long-Term Objective

Provide management with intelligent recommendations.

Examples:

### Inventory Recommendation

Management asks:

"Which vehicles should we import next month?"

System analyzes:

- Demand
- Approval Rates
- Profitability
- Default Rates
- Existing Inventory

Output:

Recommended Vehicle Mix

---

### Risk Prediction

Management asks:

"What is the likelihood this applicant defaults?"

System analyzes:

- Income
- Occupation
- Payment Behavior
- Historical Data

Output:

Risk Score

---

### Fleet Optimization

Management asks:

"Which vehicles should be retired?"

System analyzes:

- Revenue
- Maintenance Cost
- Downtime

Output:

Replacement Recommendations

---

# Development Roadmap

## Phase 1

CRM Intake & Lead Management

Deliverables:

- Laravel Breeze (Vue + Inertia)
- CRM Leads Table
- Lead Model
- Lead Controller
- StoreLeadRequest
- Public Application Form
- Internal Lead Dashboard

---

## Phase 2

Accounts & Document Vault

Deliverables:

- Account Management
- Role Assignment
- KYC Verification
- Cloudflare R2 Integration

---

## Phase 3

Vehicle Inventory

Deliverables:

- Vehicle Registry
- Asset Tracking
- Vehicle Status Management

---

## Phase 4

Contract Engine

Deliverables:

- Work & Pay Contracts
- Purchase Contracts
- Rental Contracts
- Fleet Lease Contracts

---

## Phase 5

Billing & Ledger

Deliverables:

- Invoicing
- Ledger Entries
- Payment Allocation
- Account Balances

---

## Phase 6

Payment Integrations

Deliverables:

- Paystack
- Hubtel
- MTN MoMo
- Vodafone Cash

Webhook-driven architecture.

---

## Phase 7

Fleet Operations

Deliverables:

- GPS Integrations
- Vehicle Monitoring
- Maintenance Tracking

---

## Phase 8

Analytics & Intelligence

Deliverables:

- Executive Dashboards
- Demand Analytics
- Profitability Reports
- Regional Insights

---

## Phase 9

AI Decision Support

Deliverables:

- Inventory Recommendations
- Risk Scoring
- Predictive Analytics
- Management Assistant

---

# Engineering Rules

Mandatory:

- Laravel
- Vue 3
- Inertia.js
- PostgreSQL
- Tailwind CSS

Never Build:

- Microservices
- Separate REST APIs
- JWT Architectures
- GraphQL-first Systems

Always Design For Extension.

Avoid restrictive naming conventions.

Every business workflow must be capable of supporting future acquisition models without database redesign.

Always write tests.

Also research and see which approach is best, monolithic vs seaparate

# Frontend Design & User Experience Standards

## Non-Negotiable Design Philosophy

This application is an enterprise platform, but it must not look like a traditional enterprise application.

Avoid the typical appearance of:

- Generic Laravel dashboards
- Bootstrap admin templates
- Default CRUD interfaces
- Basic Tailwind examples
- Cookie-cutter SaaS layouts
- Conventional ERP systems
- Outdated CRM interfaces

The user experience should feel closer to modern products such as:

- [Linear](https://linear.app?utm_source=chatgpt.com)
- [Notion](https://www.notion.so?utm_source=chatgpt.com)
- [Stripe Dashboard](https://dashboard.stripe.com?utm_source=chatgpt.com)
- [Ramp](https://ramp.com?utm_source=chatgpt.com)
- [Retool](https://retool.com?utm_source=chatgpt.com)
- [Attio](https://attio.com?utm_source=chatgpt.com)

The design language should communicate:

- Premium
- Fast
- Intelligent
- Minimal
- Modern
- Executive-level software

Never generate layouts that resemble internal government software, legacy banking software, or traditional ERP systems.

---

## Visual Design Principles

### Clean Minimalism

Prioritize:

- Whitespace
- Visual hierarchy
- Typography
- Content grouping

Avoid:

- Excessive borders
- Heavy shadows
- Overly colorful interfaces
- Cluttered dashboards

---

### Information Density

The platform will manage large datasets.

Design should:

- Show more information without feeling crowded
- Support power users
- Minimize unnecessary clicks
- Reduce context switching

Tables should be elegant and highly usable.

---

### Typography

Typography should carry much of the visual weight.

Prefer:

- Larger headings
- Medium-weight body text
- Clear hierarchy
- Consistent spacing

Avoid:

- Tiny fonts
- Excessive font weight variation
- Decorative typography

---

### Components

Every component should feel custom-crafted.

Examples:

- Lead cards
- Vehicle cards
- Customer profiles
- Financial summaries
- Contract views
- Fleet dashboards

Avoid default component library styling.

If using component libraries, heavily customize them.

---

## Dashboard Philosophy

Do not build dashboards consisting solely of:

```text
Total Leads
Total Customers
Total Vehicles
Total Revenue
```

This is generic and low-value.

Instead, focus on actionable intelligence.

Examples:

### Operations Dashboard

- Applications awaiting review
- Vehicles ready for deployment
- Overdue payments
- Contracts at risk
- Fleet utilization

### Executive Dashboard

- Monthly revenue trends
- Vehicle profitability
- Default rates
- Regional demand
- Inventory recommendations

Every dashboard should help a user make decisions.

---

## Tables & Data Grids

The system will be data-heavy.

Requirements:

- Sticky headers
- Fast filtering
- Global search
- Column visibility controls
- Bulk actions
- Keyboard-friendly navigation

Tables should feel similar to:

- Airtable
- Attio
- Linear

Avoid basic HTML tables.

---

## Forms

Forms should feel modern and guided.

Requirements:

- Multi-step flows where appropriate
- Contextual validation
- Intelligent defaults
- Clear progress indicators
- Mobile responsiveness

Avoid long intimidating forms.

---

## Mobile Experience

This is not desktop-only software.

All interfaces must:

- Work on mobile
- Work on tablets
- Work on laptops
- Work on large monitors

Design mobile-first and progressively enhance for larger screens.

---

## Animations

Use subtle motion.

Examples:

- Smooth page transitions
- Card hover states
- Table interactions
- Modal animations

Avoid:

- Excessive animations
- Gimmicky effects
- Slowing down workflows

Animations should improve clarity, not impress designers.

---

## AI Generation Rules

Whenever generating Vue pages, layouts, dashboards, forms, tables, or components:

DO NOT generate:

- Generic admin dashboards
- Bootstrap-like layouts
- Standard CRUD pages
- Placeholder card grids
- Basic Tailwind examples

Instead generate:

- Premium SaaS-quality interfaces
- Modern enterprise software experiences
- Executive dashboards
- Highly polished workflows
- Production-ready UI patterns

Every screen should look like it belongs in a venture-backed software company, not a coding tutorial.

The UI standard should be comparable to Linear, Attio, Stripe, and Notion rather than traditional CRM or ERP products.

---

# Version Control Conventions

## Commit Messages

Commit messages must read as if written by the team. They must never include:

- Co-author trailers attributing the commit to an AI model or assistant.
- "Generated with" or "Authored by" footers referencing Claude, Anthropic, ChatGPT, Copilot, or any AI tool.
- Mentions of an AI assistant in the subject line or body.

Subject + body only. The "why" of the change is what belongs in the message.

## Pull Request Descriptions

Same rule. PR descriptions and titles must contain no AI attribution. Skip any default "Generated with" footer that tooling tries to add.

## Branching Strategy

Every phase, feature, or section of work happens on its own branch. `main` only changes via merge after review. Direct pushes to `main` are reserved for foundational policy changes (this section, license headers, etc.) and incident response.

### Naming

- `feature/<kebab-case>` for new functionality (e.g., `feature/internal-lead-dashboard`).
- `fix/<kebab-case>` for bugfixes (e.g., `fix/wizard-state-leak`).
- `chore/<kebab-case>` for plumbing (e.g., `chore/upgrade-larastan`).
- `docs/<kebab-case>` for documentation-only changes.

Branch names are always lowercase, slash-separated, kebab-cased after the slash.

### Workflow

1. Make sure local `main` is up to date: `git checkout main && git pull`.
2. Branch off: `git checkout -b feature/<name>`.
3. Commit on that branch with clean messages (no AI attribution).
4. Push the branch when the work is reviewable: `git push -u origin feature/<name>`.
5. Open a PR against `main`. The user reviews and merges.
6. After merge, the contributor deletes the local branch, fetches + pulls `main`, and starts the next branch from there.

`main` should remain green at all times. CI failures on `main` block the next branch from cutting until fixed.

## Code Comments and Documentation

Code comments, docstrings, and in-repo Markdown (README, PROGRESS, this file, etc.) must read as the team's own work. No "AI noted that…", no Anthropic links, no assistant attribution.

This rule applies retroactively: if any historical commit, comment, or doc contains AI attribution, it should be cleaned up the next time that file is edited.
