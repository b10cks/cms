# Changelog

All notable changes to b10cks are documented here.
Commits follow the [Gitmoji](https://gitmoji.dev/) convention.

## [v2026.12.26-65f62646] — 2026-12-26

- 🐛 Require elevation before editing provider notes
- 🐛 Keep edge subjects in bounded smart crops
- 🐛 Let self-hosted VitePress pages load their static scripts
- 🐛 Send new users straight to the space or team they joined by invite
- 🐛 Separate the namespace and viewBox in the notifications SVG
- 🔧 Upgrade css-select to keep its default DOM adapter working
- 🔒️ Clear the development dependency advisories with stable releases
- 🔧 Keep css.devSourcemap for Tailwind 4.3
- 🔧 Keep dev source maps enabled with Vite 8.4
- ⬆️ Update PHP dependencies to clear Composer advisories
- ⬆️ Update frontend dependencies and adapt to Reka UI and DOMPurify
- ⬆️ Update six pinned actions for tests, releases and ECS deploys
- 🐛 Resolve per-use asset texts in live preview the same way as delivery
- 🐛 Keep gallery text and focus edits on the selected use of an image
- 🐛 Refresh the content menu when the default language changes
- 📝 Document per-use asset texts in delivery and the editor
- ✨ Edit alt, title and description for one use of an asset
- 🐛 Let an asset field's own texts win over the asset's in delivery
- Bump nesbot/carbon from 3.15.1 to 3.15.2
- Bump actions/setup-node from 7.1.0 to 7.2.0
- Bump softprops/action-gh-release from 3.0.4 to 3.0.5
- 🔒️ Keep PostHog in memory and identify by user id only
- Address Opus review findings on security hardening branch
- 📝 Record the security hardening pass and its production steps
- ✅ Expect classification options to stay out of the space update
- 🚨 Check return path characters without a control-character regex
- 🔒 Let REVERB_ALLOWED_ORIGINS restrict which sites open a socket
- 🔒 Keep the DB password out of the healthcheck and tokens out of Caddy logs
- 🔒 Match plain TRUSTED_HOSTS entries as whole hostnames
- 🔒 Read a delivery dimension as one key, not a data_get path
- 🔒 Give MCP sub-requests the caller's address and restore the space context
- 🔒 Give a restored asset version a sanitized storage key
- 🔒 Report failures in team, member and asset version endpoints instead of echoing them
- 🔒 Require content.manage and a bounded string to rename a content version
- 🔒 Scope backups and migrations to their space, keep backup passwords out of audits
- 🔒 Stop suspended accounts at social and SAML sign-in, tighten return paths
- 🔒 Keep an impersonating operator from revoking the user's tokens or social links
- 🔒 Load uploaded XLIFF without network access or a doctype
- 🔒 Answer the password reset form the same for every address
- 🔒 Run only console scripts that carry the request's nonce
- 🔒 Keep drafts inside the configured preview origins
- 🔒 Gate AI usage and costly endpoints behind abilities, limits and caps
- 🔒 Reject malformed delivery tokens as unknown and compare them exactly
- 🔒 Bound delivery filters: flat sorts, capped lists, literal LIKE, string guards
- 🔒 Check space membership before route binding and sessions on web routes
- 🔒 End access at its date and invalidate ancestor teams with a tree
- 🔒 Require an elevated root outside impersonation to write provider notes
- 🔒 Pass step outputs to the deploy notification through env
- 🔒 Drop SMIL, feImage, style and external url() references from icons
- 🔒 Validate Iconify colours and encode the CSS data URL in full
- 🔒 Bound ilum transformations: crop before scaling, cap outputs and sources
- 🔒 Keep drafts, versions and delivery errors out of the CDN
- 🔒 Stop member managers from raising their own space role
- 🔒 Keep automation secrets out of logs and stored execution errors
- 🔒 Compare one-time sign-in codes as strings in constant time
- 🔒 Ask for the second factor before 2FA is disabled or its codes rotated
- 🔒 Store only validated settings for a new space and bind its slug check
- 📝 Record the Stripe release, the CloudFront fix and the blocked SDK updates
- Bump softprops/action-gh-release from 3.0.3 to 3.0.4
- Bump docker/login-action from 4.7.0 to 4.8.0
- 📝 Record the round 4 follow-ups branch
- 🔒 Ship the webhost package without a trust-all proxy and the public storage link
- 🔒 Enforce a delivery token's execution limit without usage tracking
- 🔒 Keep action config and execution results from users who may only trigger
- 🔒 Require invite rights to send a payment request to a non-member
- 🔒 Check a role's abilities, not only its level, before assigning it
- 🔒 Require a team and the create policy for new spaces
- 🔒 Ask for a second factor before a root elevation and stop minting operator tokens

## [v2026.12.7-b650cbda] — 2026-12-7

- 📝 Describe the Stripe setup without account and price ids
- 🐛 Default the plans to the real prices of €25/€75/€175/€350
- 📝 Record the Stripe end-to-end run and the SDK branch
- 🐛 Keep one plan period per purchase when webhooks arrive together
- ✨ Link plans to Stripe prices by lookup key without prompts
- 📝 Note the dedicated Stripe app key
- 📝 Record where the live Stripe secrets live
- 📝 Record the live b10cks Stripe catalog, portal and webhook
- 📝 Record the b10cks Stripe account and its sandbox setup
- 📝 Record the b10cks Stripe sandbox setup
- 📝 Record the Stripe billing branch and the steps waiting on Mike
- 📝 Document billing on Stripe
- ✨ Bill spaces through Stripe Managed Payments instead of LemonSqueezy
- ➕ Add stripe/stripe-php for billing
- 📝 Record the passkey release

## [v2026.12.3-e318d2db] — 2026-12-3

- 🔒️ Refuse passkeys of deleted users and test the sign-in checks
- 🐛 Keep the rate limit from losing a passkey the device already stored
- ⬆️ Update symfony/serializer past two security advisories
- 🔒️ Use each passkey challenge once across requests and keep several pending
- 🐛 Word the passkey step-up for both factors and register usePasskeys in the generated auto-imports
- 📝 Document passkeys and regenerate the API specs
- ✨ Add passkeys to the login page and the security settings
- ✨ Sign in and confirm sensitive actions with passkeys
- ➕ Add web-auth/webauthn-lib for passkeys

## [v2026.12.3-93803688] — 2026-12-3

- 💚 Keep the usage history test's rows on one day near midnight
- 🔒 Sign Reverb in as a named Redis user

## [v2026.12.1-f5679803] — 2026-12-1

- ⬆️ Update the PHP and JavaScript dependencies

## [v2026.11.19-935be76e] — 2026-11-19

- 📝 Record the large image fix release

## [v2026.11.19-1a68a417] — 2026-11-19

- 📝 Record the large image fix branch
- 🐛 Resize images of 100 megapixels and more
- 📝 Record the date field picker release

## [v2026.11.19-0bb8af3f] — 2026-11-19

- 📝 Record the finished date field picker branch
- 💄 Wrap the date and time inputs in narrow columns
- ♿️ Give date and time segment fields an accessible name
- 🐛 Compare date field bounds the way the backend does
- 📝 Record the date field picker branch
- ✨ Pick date and time fields with a calendar instead of the native input
- 🐛 Accept time field values in the editor's date validation
- 🐛 Keep a date field's format when the editor normalizes its schema
- 📝 Record the block type release
- 📝 Record the dependency update and the open Dependabot PRs
- ⬆️ Update the PHP dependencies
- ⬆️ Update the JavaScript dependencies
- 📝 Record the block type release
- 🐛 Stop the plan badge and actions overlapping on touch space cards
- 🐛 Keep the content tree's status dot and row menu usable on phones
- 💄 Fit the remaining admin areas on phone screens
- 🚸 Show hover-only actions and field hints on touch screens
- ✨ Make entries editable and publishable on a phone
- ✨ Give phones a bottom tab bar and tighter page gutters
- Bump docker/login-action from 4.6.0 to 4.7.0
- Bump actions/setup-node from 7.0.0 to 7.1.0
- Bump aws-actions/amazon-ecs-render-task-definition from 1.9.0 to 1.9.1
- Bump shivammathur/setup-php from 2.37.2 to 2.40.0
- Bump aws-actions/amazon-ecs-deploy-task-definition from 2.6.3 to 2.6.4

## [v2026.11.18-8d87c0f0] — 2026-11-18

- 🐛 Keep the move error for an empty tree operation batch
- 📝 Record the block type change
- ✨ Change an entry's block type from its config pane
- 🐛 Let a block type change drop old fields and keep required gaps for publish
- 📝 Record the block translation copy branch
- ✨ Take a block's translations along when it is copied, cut or duplicated
- 🐛 Refuse a translation save that would overwrite a newer version
- 🐛 Keep translation memory hits out of the AI review marks
- ✨ Break the translation view into sections and step through open fields
- ✨ Track AI translations until a person reviews them
- 🚸 Keep edited fields in the status filter until the next save
- 🐛 List translation fields in the order the editor shows them
- 📝 Record the resolved language release

## [v2026.11.12-6c57e90e] — 2026-11-12

- 📝 Record the content resolved language branch
- 📝 Regenerate the Data API spec for the content language fields
- ✨ Tell delivery clients which language a content entry was served in
- 📝 Record the ilum derivatives release

## [v2026.11.11-c3bffb30] — 2026-11-11

- 📝 Record the ilum derivatives branch and the pending CDN invalidation
- 🐛 Accept format=jpeg on ilum URLs as another name for jpg
- ⚡ Strip metadata from ilum derivatives, convert colours to sRGB and tune the encoders
- 📝 Record the delivery rate limit release

## [v2026.11.11-1e529ab0] — 2026-11-11

- 🐛 Raise the delivery rate limit, make it configurable and keep the revision endpoint out of it
- 📝 Record the round 4 release, the rolled back attempt and the open follow-up branch

## [v2026.11.10-bf446a04] — 2026-11-10

- 🐛 Serve a delivery revision from the future with a short cache lifetime instead of a redirect

## [v2026.11.10-d42176ea] — 2026-11-10

- 📝 Drop the stale language-only amendments entry from the status
- 📝 Record security round 4, its draft advisories and the open decisions
- 🔒 Render Markdown without images, media or inline CSS
- 🔒 Refuse the public Reverb secret at setup and keep tag names out of release scripts
- 🔒 Harden icon SVG sanitizing, SVG rasterizing, asset replace paths and the URL guard
- 🔒 Tie social linking, invite verification and SAML logout to real proof
- 🔒 Count failed second-factor codes at sign-in and fix the login throttle keys
- 🔒 Close four smaller authorization gaps in the Management API
- 🔒 Attach only people of the organisation to a team without an invite
- 🔒 List only the invoices of the space's own subscriptions
- 🔒 Enforce comment abilities, notify only readers and close mail quotes
- 🔒 Bound automation mail and keep trigger payloads out of the action config
- 🔒 Stop single-file share downloads once the download limit is reached
- 🔒 Let only content editors join the live collaboration channels
- 🔒 Redirect delivery revisions from the future and throttle unknown tokens
- 🔒 Keep unpublished translations out of published delivery responses
- 🔒 Require owner rank and the same organisation to move a team
- 📝 Record the language switch commits
- 💄 Make single-language entries obvious and switchable
- ✨ Let an entry without translations switch its language
- 🐛 Open the create dialog's language menu again

## [v2026.11.10-446038c7] — 2026-11-10

- ⬆️ Bump versions
- 📝 Record the language-only amendments branch
- ✨ Delete all selected items in a blocks field at once
- 💄 Move the create dialog's language choice to a quiet footer button
- ✨ Gate single-language entries behind a space setting
- 🐛 Sort single-language entries among their tree siblings
- 📝 Record the language-only entries release and the localization source fix

## [v2026.11.10-9efad849] — 2026-11-10

- ♻️ Define the content detail query once
- 🐛 Show the latest source language values in the localization view
- 📝 Record the language-only entries PR
- 📝 Record the language-only entry rules
- ✨ Create, find and edit entries that exist in one language
- ✨ Allow entries that exist in one non-default language only
- 🐛 Keep other-language entries out of fallback listings
- 📝 Record the glossary removal release and the branch cleanup

## [v2026.11.10-191e959a] — 2026-11-10

- 📝 Record the glossary removal branch
- 📝 Regenerate the API spec without the glossary
- 🗃️ Archive and drop the glossary tables
- 🔥 Remove the AI glossary from runs, tools, reviews and the API
- 🌐 Remove glossary copy from all locales and reword what mentions it
- 🔥 Remove the glossary editor, glossary suggestions and findings on AI proposals
- 🔥 Count only conflicts in content flags and operation changes
- 🔥 Drop glossary terms and checks from the translation editor
- 📝 Remove the glossary from the docs
- 📝 Document knowledge descriptions and the glossary cleanup, regenerate the API spec
- ✨ List reference documents in every run by their description
- 🔥 Remove the older glossary term endpoints, case_sensitive and version 1 snapshots
- 📝 Document the style guide limit and record the branch
- ✨ Give every style guide to the model whole, up to 20,000 characters

## [v2026.11.10-b0883032] — 2026-11-10

- 📝 Record the translation memory management branch
- 📝 Document the translation memory endpoints and regenerate the API spec
- ✨ Let people list, correct and delete translation memory pairs

## [v2026.11.9-df172646] — 2026-11-9

- 📝 Record the localization preview merge release
- 🎨 Format the localized content merge and its tests
- 🐛 Keep non-translatable fields from the source in the localization preview
- 📝 Record the localization preview merge fix
- 🐛 Show translated rich text whole in the localization preview

## [v2026.11.9-0e7e8ec6] — 2026-11-9

- 📝 Record the asset reference boundary and the production repair commands
- ✅ Cover asset, link and reference values on paste and duplicate
- 🐛 Store every asset reference under the id of its asset
- ✨ Offer a reload when the server runs a newer release than the tab
- 🔨 Rewrite foreign asset ids in stored content on reindex
- 🐛 Remap pasted asset references during space migration
- 📝 Record the asset reference fix and the reindex it needs
- 🐛 Resolve asset references through their full_path when the id is foreign
- 📝 Record the i18n follow-ups and the open repair run
- 🐛 Move an entry's translations with it through the move endpoint
- 🐛 Move translations along even when the destination has no translation
- 🐛 Match overlay nested items by id, by position only without one
- 🔧 Run a given command instead of the server in the container entrypoint
- ✨ Deliver each entry's canonical id

## [v2026.11.9-3f39b47b] — 2026-11-9

- 📝 Mark the overlay structure PR merged and the tree repair as next
- 📝 Record the translated slug work and the overlay structure PR
- 🔨 Re-home translated children in content:repair-tree
- 🐛 File every translation under its parent's translation
- 🔨 Add content:rebuild-full-slugs to repair stale full slugs
- 🐛 Propagate translated parent slugs to children filed under the canonical parent
- 🐛 Store an overlay translation's nested items with the canonical block type
- 🐛 Keep the canonical structure when an overlay translation stores a stale block
- 🎨 Format the schema value merger and validator with Pint

## [v2026.11.9-2e5b4feb] — 2026-11-9

- 🐛 Validate table translations merged onto the source table
- 📝 Record the asset delivery release and the open website cache decision

## [v2026.11.9-7c0af061] — 2026-11-9

- ⬆️ Update PHP and JS dependencies within their version ranges
- 📝 Document asset change signals, the usage filter and asset data updates
- ✨ Filter the asset library by used and unused files
- ✨ Signal content_published automations when a shown asset changes
- 🐛 Deliver asset texts in the requested language for untranslated entries
- 🐛 Cache spaces/me for 5 seconds so syncRevision reads a current revision
- 🐛 Give every content change its own delivery revision

## [v2026.11.6-43268821] — 2026-11-6

- 📝 Record the large-page AI translation fix waiting on review
- ⚡️ Apply streamed AI translations in batches on the localization page
- 🐛 Queue the background job before an inline run's stream closes
- 🐛 Stream AI replies in production instead of delivering them at the end
- ➕ Add symfony/http-client for streamed AI provider calls

## [v2026.11.6-91d4320d] — 2026-11-6

- 📝 Record the AI Translate fix waiting on review
- 🐛 Keep the rich text editor patching when its AI menu unmounts
- 📝 Record the release and the open locale switch report

## [v2026.11.6-04136717] — 2026-11-6

- 📝 Record the translation toolbar and the prepared release
- ✅ Mock the space and its settings in the meta field tests
- 📝 Record the rated rule for the translation view toolbar
- 💄 Filter the translation view by status from a sticky legend
- 📝 Record the translation view upgrade and its screenshot data
- 📝 Regenerate the API specs for the translation endpoints and security round 3
- ✨ Show outdated translations, glossary and memory in the translation view
- 📝 Record the rated rules for the entry editor fields and the meta preview
- ✨ Preview search and share cards per platform in the meta field
- 💄 Theme the map for dark mode and join the coordinates to it
- 💄 Make the rich text toolbar and editor one field
- ✨ Pick references with the link field's entry search and show them as rows
- 💄 Show each price as one field with the region in front and the currency behind
- ✨ Head an opened nested item with its title, its ancestors and a back button
- 💄 Run the insert line across the whole list and center the end button
- 💄 Mark the current space with the menu wash and a check instead of the accent fill
- ✨ Let form fields put a count or an action at the end of their label row
- 🌐 Add the strings for the entry editor polish in all languages
- 📝 Record security round 3 on main and its draft advisories
- 🔒 Escape user values in mail lines for HTML and Markdown
- 🔒 Leave the content of unpublished ancestors out of published breadcrumbs
- 🔒 Link LemonSqueezy purchases only to the subscription the app created
- 🔒 Ask for the account's own 2FA after a SAML sign-in
- 🔒 Keep a 2FA step-up to the browser session that passed it

## [v2026.11.6-c74a9a65] — 2026-11-6

- 📝 Record the merged release set and the open settleBatch fix
- 📝 Record the SchlafTEQ review drafts in the status
- 📝 Record the rated rules for editor surfaces, navs, radios and the team switcher
- 🌐 Add the strings for the reworked editor surfaces in all languages
- 💄 Share one radio card, put Mass Edit on one toolbar row and show the team path
- ✨ Rework the asset, link, preview, config and info surfaces of the editor
- 💄 Tidy notifications, tree navs, Select and the app rail order
- ✨ Reorder schema fields, sections and option lists the way blocks reorder
- 🔥 Remove the unused InviteService
- 🐛 Publish a chosen version through the regular publish path
- ⚡️ Stop minting a throwaway token for every signed-in MCP call
- 🐛 Name the field users.updatePassword actually expects
- 🔒 Reject .user.ini uploads by their full name
- 🔒 Escape every value the asset XLIFF export writes into XML
- 🔒 Serve only avatars and icons through the ilum storage literal
- 🔒 Reject path separators in MCP operation arguments
- 🔒 Keep a browser impersonation in force for MCP sub-requests
- 🔒 Check that content and block versions belong to the entry in the URL
- 🔒 Keep the session when a SAML logout message does not validate
- 🔒 Refuse SAML responses that answer no sign-in started in this session
- 🔒 Require a password or TOTP step-up before linking a social login
- 🔒 Create and drop space databases through a named admin connection
- 🔒 Require the same proof to decline an invite as to accept it
- 🔒 Reject uploads finfo detects as PHP
- 🔒 Resolve the automation space from the bound context, not request input
- 🔒 Never resolve a saved space connection without its own database
- 🔒 Keep asset file paths inside the asset's own directory
- 🔒 Refuse personal access token abilities nothing enforces
- 🔒 Block linking a social login while impersonating
- 🔒 Stop team admins demoting owners through the add-member endpoint
- 🔒 Make SAML-provisioned accounts use the mailed token to claim invites
- 🐛 Hash uploaded assets from the local file, not the S3 upload stream
- 📝 Record the settled block, comment, control, overlay and data rules
- 💄 Repair the UI kit tokens and polish every shared component in both themes
- 🌐 Add the strings for comments, the tree menu, blocks and failed reads in all languages
- 🐛 Stop the Team Selector scrolling sideways and pushing the header wide
- ✨ Group the content tree menu and rail, and filter drafts and changes apart
- ✨ Rework the blocks field so depth stops costing width
- ✨ Let comments say where they belong and mention people by name
- 📝 Warn about empty fields and truncation in mixed slug patterns
- 📝 Spell out how to backfill serials and move URLs to a slug pattern
- 📝 Record the contrast, failed state, translation and narrow screen rules
- 💄 Give white-on-accent fills and status text enough contrast
- ♿ One tab stop per tooltip trigger, and names on unnamed controls
- 📱 Fit assets and the team area on narrow screens
- ✨ Make the translation view say which language is which
- ✨ Show failed reads and empty results as what they are
- 🐛 Open the content tree at a readable width
- 🐛 Keep team and provider pages on reload instead of a bare 404
- 📝 Document AI in the user guide and record the design and API changes
- ✨ Start, plan and follow AI operations and edit glossaries in the app
- ✨ Run AI content operations and normalize glossaries
- ✨ Group the spaces start page by team and lay out team cards like an overview
- 📝 Correct the retry_after note on the heavy queue worker
- ⚡ Cap the import summary lists at 200 rows
- 🐛 Report malformed CSV rows and shared filenames as row errors
- ⚡ Index asset filenames for imports that match by name
- ✨ Show live progress in every import dialog
- ✨ Stream every file import with row progress
- ⚡ Validate spreadsheets from their header row only
- ⚡ Check asset usage once per bulk write instead of per asset

## [v2026.11.5-00c931f0] — 2026-11-5

- 🔒 Dump the space database in space backups, not the management database
- 🚑️ Drop the multi-valued asset_ids index that crashes Aurora

## [v2026.10.31-6852a93a] — 2026-10-31

- ♿️ Move editor blocks from a focusable grip with the arrow keys
- 🚚 Number the asset reference index migration after the AI reasoning one
- 🐛 Refetch asset usage counts after content writes
- 🐛 Refresh the delivery cache when a published asset changes
- 🐛 Count asset usage from every version that can still go live
- ✨ Add content:reindex-references to rebuild stored reference ids
- 🐛 Point migrated content at the target space's asset ids
- ✅ Pin the root URL in the delivery snapshot test
- ✅ Lock delivery output and query counts on a payload fixture
- ⚡ Load the space connection with the delivery token
- ⚡ Stop fetching version payloads twice in the delivery index
- ⚡ Leave searchable_content out of version links and relations
- ⚡ Skip link and asset passes when there is nothing to inject
- ⚡ Seed the folder metadata resolver from the folder index
- ⚡ Purify asset and folder names on write, not on every read
- ⚡ Expire cached content menus after an hour, not a day
- ✨ Overhaul the AI integration: animated icons, model logos, reasoning levels
- 📱 Stack the settings nav above the content on small screens
- 🐛 Save the AI switch, model and favourites
- 🐛 Return each driver's models as a list
- ✨ Add reasoning effort to AI configs and runs
- 🔥 Park verified domains and the provider activity rollup on their own branches
- ✨ Turn the teams page into a dashboard and restore the classic team switcher
- 📝 Align the team management concept with what was built
- ✅ Elevate root in merged tests and count the overview refresh
- ✨ Answer AI questions in the composer and show each turn's work
- ✨ Return steps, answers and sources with every stored thread turn
- ✨ Accept the user's own answer to an AI question with options
- ✨ Gate root writes behind elevation and grow the provider console
- ✨ Rebuild the team area as a workspace with overview, people matrix and switcher
- ✨ Manage team domains and join requests in the UI
- ✨ Turn the provider dashboard into an investor dashboard
- ✨ Add team overview, access matrix, activity and expiring access APIs
- ✨ Verify team email domains and let matching users join
- ✨ Add provider metrics endpoint with monthly revenue, growth, engagement and AI figures
- 📝 Plan team management v2 and provider console
- ✨ Sync existing canvas drafts to collaborators who join late
- 🐛 Keep sibling order when undo, redo and AI changes reach peers
- 🐛 Place remote canvas cursors where the peer actually points
- 🐛 Refresh paste buttons when another tab copies blocks
- ✨ Paste blocks only where the field accepts all of them
- 🐛 Keep asset references when pasting blocks
- 🔥 Remove the unused Assets.upload API method
- 🐛 Read single asset responses without the data envelope
- 🐛 Render the selected registry icon instead of a similar one

## [v2026.10.28-d6453c41] — 2026-10-28

- 🐛 Drop imagedestroy calls deprecated in PHP 8.5
- ⬆️ Upgrade laravel/mcp to 1.1 and openai-php/laravel to 0.21
- ⬆️ Bump versions
- 🐛 Roll back failed translation batches on the space connection
- ✨ Include referenced AI attachment files in space backups
- 🧹 Prune replay events 30 days after AI runs finish
- 💄 Adjust AI message surfaces and line spacing
- 🐛 Keep AI run state scoped to its space and turn
- ♻️ Store AI runtime history in each space database
- 🐛 Reject block proposals missing required attributes
- ✨ Let the AI propose new blocks and edits to block definitions
- 📝 Specify AI proposals for block definitions
- ✨ Let the AI add and remove blocks in block lists
- ✨ Show accepted AI changes in the open editor without a reload
- 🐛 Show one placeholder in the AI composer
- 💄 Align the composer editor with its chips and controls
- 📝 Record the thread list and composer layout rules
- 💄 Polish the AI threads list, thread view and composer
- 🐛 Refuse images for models without vision before the run starts
- 📝 Regenerate the API specs with AI attachments
- ✨ Keep writing in settled threads and give refused files back
- ✨ Give thread rows their context and first skill
- 💄 Restyle the AI threads dock after T3 Code and add attachments
- ✨ Add AI message attachments and the settled thread count
- 📝 Specify the T3 Code style thread UI and AI attachments
- 🐛 Fix AI dock issues found in the browser walk-through
- 🐛 Store the composer's chips as a thread's context
- ✨ Add the AI threads dock and replace the inbox
- 📝 Regenerate the API specs with AI threads
- 📝 Add AI surfaces rules to DESIGN.md
- 🔒 Hide changesets of private threads and expose thread operations over MCP
- ✨ Add AI threads and replace the inbox
- 📝 Specify AI threads to replace the inbox
- 💄 Keep inbox rows at the top, source badges on one line and switches off inherited skills
- 💄 Simplify the AI settings, knowledge, skills and inbox UI
- ✨ Add inherited AI knowledge lists, skill customize and inbox entry counts
- 📝 Mark AI V2 as merged
- 🐛 Release the cost reconcile job instead of failing the run when OpenRouter has no cost yet
- 🎨 Format the MCP glossary upload test
- ✨ Accept base64 file arguments in mgmt_call and add glossary and knowledge file operations
- 🐛 Pass the AI owner route parameter before IDs in shared AI controllers
- ✨ Feed editor translations and edited selection proposals into AI learning
- ✨ Built-in bulk skills, calibrated preflight and Cmd+K title
- 📝 Plan W6: built-in bulk skills and finishing follow-ups
- ✅ Run the data entry translation count test on the fake AI driver
- 📝 Mark AI V2 waves as merged
- 📝 Regenerate the API specs with the AI routes
- ✨ Reconcile AI run cost, add prompt cache breakpoints, mirror operations and add search_content over MCP
- ✨ Add glossary suggestions, proposal edits and schedule settings to the UI
- ✨ Add translation memory, the AI learning loop and scheduled agents
- 🐛 Keep Ask AI in the command palette working while typing
- 🐛 Serve AI inbox and settings deep links and bind the space on shared AI routes
- 🐛 Drop sibling composable import from useDataEntryTranslation
- 🐛 Count translated data entries across nested closures
- 📝 Record settled AI V2 decisions and add W5
- 🐛 Pass the run to proposal tools after the W2 and W4 merge
- ✨ Add the AI inbox, Cmd+K tasks and bulk AI actions
- ✨ Add AI changesets, preflight and the inbox API
- ✨ Expose AI skills and knowledge over MCP and add the search_content tool
- ✨ Run every AI feature through useAiRun and add AI settings pages
- ✨ Add the AI run service, skills and knowledge base
- ✨ Port the message, scroller and questionnaire UI for AI V2
- 📝 Add the AI V2 briefing and milestone plan

## [v2026.10.27-af899e62] — 2026-10-27

- ⬆️ Bump versions
- 🐛 Install the zip extension so XLSX imports work in production
- 📝 Record the settled UI rules in DESIGN.md
- 💄 Style the content editor's tab rail like the main sidebar
- 💄 Put usage and billing in single panels instead of a card inside a card
- ✨ Regroup the space dashboard with sparkline tiles and token-styled charts
- 🌐 Update copy for the dashboard, usage page and page headers in all locales
- 💄 Lay settings out as two-column sections, full width where tables need it
- 💄 Space select chevrons away from the text and drop a duplicate one
- 💄 Move field hints and page explanations behind info tooltips
- 💄 Give tags their own chip fill so they stand out in dark fields
- 💄 Select tree rows like the asset tree and keep them on one line
- 🎨 Add Panel and SettingsSection primitives with chip, tree, series and figure tokens

## [v2026.10.22-ea2caf65] — 2026-10-22

- ⬆️ bump versions
- ♿️ Keep block actions out of the accordion toggle button
- 🐛 Move blocks past hidden neighbours from the preview
- 🐛 Resolve internal links in live preview pushes
- 🐛 Drag schema list rows by their grip only
- 📝 Describe the delivered shape of live preview pushes
- 🐛 Show asset edits in the live preview right away
- 🐛 Keep hidden blocks out of the preview when the Data API drops them

## [v2026.10.21-a1134c00] — 2026-10-21

- 🔧 regenerate auto-imports for the VersionGroup type
- 🐛 gate the asset dialogs, not the buttons that open them
- ⚡️ return the changed menu rows from tree operations
- 💄 browser theme-color follows the in-app theme
- ⚡️ keep tiptap out of the startup bundle
- 🐛 eager load version assets for the content list
- 💄 use the destructive token for the rich text error border
- ♿️ label ArrayInputField as a group instead of a dangling for
- 🔥 remove unused calendar date formatter from ReleaseCard
- 💄 format dashboard trend chart labels with the chosen date order
- 🐛 group version lists by day in the display time zone
- 💄 replace spinner-only loading blocks with shaped skeletons
- 🔥 drop unused loading strings
- 💄 show comment skeletons until field comments load
- ⚡️ mount asset list dialogs on first open
- ⚡️ show navigation progress and load route chunks during auth checks
- 💄 paint the dark theme before the bundle loads
- ⚡️ load only the active locale before mount
- ⚡️ patch the content menu from writes instead of refetching it
- ⚡️ Patch comment and asset caches optimistically instead of refetching
- ⚡️ Add editor loading skeleton and hover prefetch for blocks and data sources
- ⚡️ Mount asset dialogs on first open and load details and upload lazily
- 🐛 Route usage, subscription and release dates through useFormat
- ✨ Choose date order, clock and time zone on the account page
- ♿️ translate icon-only close and remove labels
- ♿️ link field hints and errors to their inputs
- ✨ rename asset folders with F2 and expand them on drag hover
- ✨ keep a rename open when saving it fails
- 🐛 show loading rows instead of the empty state in asset list and data source entries
- 💄 show row skeletons instead of a spinner in version and template lists
- 💄 keep the live usage card in place while usage loads
- 💄 hold the comment list's shape while it loads

## [v2026.10.21-57eecde4] — 2026-10-21

- ✅ Use a void action in the automation trigger cache test
- 🐛 Lock the content row before its versions on every publish path
- 🐛 Rebuild the automation trigger cache from the primary
- 🐛 Report a followed bulk run as another run and reject the request
- 🐛 Broadcast the bulk publish summary when the run fails
- 🐛 Renew the bulk publish lock when the job starts
- 🐛 Lock versions when clearing schedules on publish
- 💡 Regenerate the mgmt spec for the bulk publish 409 body
- 💡 Keep the docker example on database sessions, point at Redis
- ⚡ Default the docker example to Redis sessions
- 🚸 Follow the active run when a bulk publish is rejected with 409
- 🐛 Keep publish successful when the search index is unreachable
- 💡 Update mgmt docs
- ⚡ Run bulk publish as a queued job with progress
- ⚡ Sync the search index for many entries in one request
- ✅ Account for the skipped automation lookups in the query-count tests
- 🐛 Keep policy registration when scoping AuthorizationService
- ⚡ Send one summary broadcast for bulk imports and slug updates
- ⚡️ Cut redundant queries and a broadcast from publish and autosave
- ⚡ Skip the automation lookup when a space has no active triggers
- 🐛 Stop bulk-publish deadlocks and settings lost updates on content writes
- ⚡ Reuse tenant DB connections across Octane requests
- ⚡ Add the missing space DB indexes with a self-healing migration
- ⚡ Use the Redis rate limiter when the cache is Redis
- ⚡ Memoize the authorization graph per request
- 🐛 Clamp per_page on notification and asset sub-resource lists
- ⚡ Make the Octane worker count configurable
- 🚸 Move the unpublished filter into the content tree search
- ✨ Pin ancestor rows to the top of the content tree while scrolling
- 🐛 Keep the single-block drag refusal in tree and canvas
- 🐛 Reorder editor blocks only from the grip
- ⬆️ Bump versions
- ⚡️ Broadcast one change event per translation import
- 🐛 Stop long requests dying at 59 seconds under FrankenPHP
- 🚸 Keep single blocks at the root when dragging

## [v2026.10.7-6581fcf3] — 2026-10-7

- ✨ Stream content translation imports with live progress
- 🐛 Stop AI streams closing output buffers they did not open
- 💡 Regenerate docs
- ⬆️ Bump versions
- ✨ Publish and unpublish the whole tree selection from the context menu
- ✨ Publish, unpublish and release several entries in one request

## [v2026.10.7-c8b1d139] — 2026-10-7

- 📌 Pin vue-tsc to 3.3.11 to keep typecheck green
- Bump actions/setup-node from 4.4.0 to 7.0.0 (#55)

## [v2026.10.7-c0df92e4] — 2026-10-7

- ⬆️ Bump versions
- 🐛 Show discarded changes as reverted in the live preview
- 🐛 Stop the live preview showing the previous page after a switch
- 🐛 Keep translations from loading forever after a language switch
- 🐛 Stop the translation editor crashing on repeated language switches
- ⬆️ Bump versions

## [v2026.10.2-07318a6d] — 2026-10-2

- ✨ Override an asset's focus point per content usage
- 🐛 Save and close the asset dialog from content fields
- 🐛 Keep the geo map below open dialogs
- ⬆️ Bump versions
- 💄 Fix the asset details layout on small screens
- 🐛 Keep dialog footers at the bottom in Chrome

## [v2026.10.1-484a50c4] — 2026-10-1

- ⬆️ Bump versions
- 🔧 Regenerate the auto-import declarations
- ✨ Add a more-actions menu to block items in the editor

## [v2026.9.30-beb517ac] — 2026-9-30

- ⬆️ Bump versions
- 🐛 Open preview block picker after the field renders
- 🐛 Preserve block arrays during inline preview edits

## [v2026.9.29-7660b783] — 2026-9-29

- ⬆️ Bump Composer dependencies
- ⬆️ Bump remaining Bun dependencies
- ⬆️ Upgrade drag and drop, VueUse and Vitest
- ✨ Wire preview field edits, field select, and block actions into the content page
- ✨ Keep the rich text editor in step with edits from the preview
- ✨ Run block actions, moves, and hide/show requested from the preview
- ✨ Speak every preview bridge protocol version the site SDKs announce
- 💡 Update docs
- 🌐 Translate new asset classification and editor messages
- 🐛 Complete locale messages and select Russian plurals correctly
- 🐛 Localize dates for Spanish, French, Russian and Turkish
- Bump docker/setup-buildx-action from 4.3.0 to 4.4.1
- Bump docker/build-push-action from 7.3.0 to 7.4.0
- Bump aws-actions/configure-aws-credentials from 6.2.3 to 6.3.0
- Bump docker/setup-qemu-action from 4.2.0 to 4.4.0
- feat(i18n): register new locales in plugin and backend config
- feat(i18n): add es, fr, ru, tr locale payloads
- Bump softprops/action-gh-release from 3.0.2 to 3.0.3

## [v2026.9.28-e65d78eb] — 2026-9-28

- ✅ Align asset classification test with field limits
- 🥅 Recover from stale chunks after a deploy
- ♻️ Batch position updates through the query builder
- ♻️ Share CSV row ordering between whole and batched exports
- 🐛 Keep batched CSV exports from repeating or skipping tied rows
- ⚡ Hydrate content relations only when a request resolves them
- ✅ Expect cancellation signals in CRUD query tests
- 🐛 Keep batched content positions integer-typed on PostgreSQL
- ⚡ Bound CSV export memory with batched extraction
- ⚡ Batch sibling position updates
- ⚡ Skip unused work in content delivery
- ⚡ Load rich editors and analytics only when needed
- ⚡ Cancel stale reads and reuse complete content saves
- ⚡ Stop copying the full content tree on nested edits
- ⚡ Index content picker items once per menu version
- ⬆️ Bump versions
- 💄 Rework the notifications overlay
- 🐛 Let a max-height ScrollArea scroll instead of clipping
- ✨ Track and improve AI asset classification runs
- 🐛 Record only metadata fields AI actually writes
- 🐛 Guard classification image conversion and stream large sources
- 🐛 Keep throttled asset jobs alive and retry temporary AI failures
- 🐛 Show option labels on multi-select combobox chips
- ✨ Offer AI classification in the asset library
- ✨ Classify assets with a vision model in the background
- ✨ Let AI drivers carry image parts
- ⬆️ Bump versions
- 🐛 Keep configured S3 transfers on self-hosted upgrades
- 🐛 Preserve unsaved names when uploading an avatar
- 🐛 Show an uploaded avatar everywhere without a reload
- 🔧 Refuse to install without an explicit edition
- 🔧 Default self-hosted transfers to local disk and AI to one key
- 🐛 Bucket space stats trends on SQLite space databases
- 🐛 Name the 2FA status route 2fa.status
- 🐛 Delete a space once its name is typed
- 🐛 Show an uploaded space icon without a reload
- 🐛 Store space icon paths that fit the column

## [v2026.9.17-b4c3aa25] — 2026-9-17

- ⬆️ Bump versions
- ⏪ Run the scheduler with schedule:work again
- 🔧 Add production error alarms for b10cks
- 🔇 Quiet admin API, supervisord and scheduler log noise
- 🔊 Log why a social login failed and quiet a benign slug race
- 🐛 Answer a duplicate registration race with a 422
- 🐛 Insert uploaded assets once, with their path
- 🐛 Transform oversized animations as a still first frame
- 🐛 Size broadcast payloads the way Reverb receives them
- 🐛 Answer non-ASCII delivery lookups with a 404
- ✨ Link internal links to blocks on a page
- ♻️ Extract search match highlighting into HighlightedText
- ♻️ Share block item titles outside the blocks editor

## [v2026.9.16-b7c94a2b] — 2026-9-16

- ⬆️ Bump versions
- 🐛 Ignore richtext schema defaults that are not a document
- 🐛 Load empty richtext values as an empty document

## [v2026.9.15-f292d40b] — 2026-9-15

- 💄 Expand newly added items in the blocks field
- 💄 Show unsaved changes next to the block save button
- 🐛 Clear the block editor's unsaved state after saving
- 🐛 Keep the preview in sync with nested collaborator edits
- ⬆️ Bump versions

## [v2026.9.9-5020be28] — 2026-9-9

- ⬆️ Bump versions
- 💄 Improve design tokens and their usages with focus on light mode

## [v2026.9.7-c1a4f481] — 2026-9-7

- 👷 Smoke check the delivery API after deploy and roll back on failure
- 🐛 Resolve the delivery slug service space lazily

## [v2026.9.7-513f02b0] — 2026-9-7

- ⬆️ Bump versions
- ⚡ Batch localized link lookups across delivered content
- 🐛 Reject invalid delivery pagination before querying
- 🐛 Honor inherited permissions in realtime channels
- ⚡ Release tenant connections when workers switch spaces
- 🐛 Retry search indexing after publication commits
- 🐛 Fail backups when database dumps or asset copies fail
- 🔒 Sandbox field plugins when opened directly
- 🔒 Enforce delivery authorization and throttle authenticated tokens
- 🔒 Keep database passwords out of backup processes
- 🔥 Remove the ineffective delivery micro-cache
- ⚡ Stream asset data transfers in bounded chunks
- 🔒 Keep internal failures out of API responses
- Bump docker/setup-buildx-action from 4.2.0 to 4.3.0
- Bump aws-actions/amazon-ecr-login from 2.1.6 to 2.1.7

## [v2026.9.1-b6eb0ce5] — 2026-9-1

- 💡 Update mgmt api docs
- ⬆️ Bump versions

## [v2026.8.27-0ccd6dda] — 2026-8-27

- ⬆️ Bump versions
- 🔧 Regenerate the auto-import declarations
- ✨ Drag a folder tree into the asset library
- ✨ Add a tree view for staged uploads
- ✨ Upload a batch of assets in the background
- ✨ Read a dropped folder tree out of the browser
- ✨ Materialize a whole folder path in one request
- 🔒 Bound string length even when the value is blank
- 🚸 Offer only the icon sources a field really has
- 🐛 Stop a settings-only save from creating a draft version

## [v2026.8.26-876f2e0b] — 2026-8-26

- 🐛 Write avatars and icons to the disk they are served from

## [v2026.8.26-1e7a3bf6] — 2026-8-26

- 📝 Regenerate the management API spec
- ✨ Show roles inherited from a parent team
- 🚸 Keep the create button locked until a parent is picked
- 🔒 Let only a root user set the team type
- 📝 Regenerate the management API spec
- 🚸 Show the team hierarchy in every parent picker
- 🚸 Offer the system blueprint only to root
- ♻️ Extract a shared hierarchical team selector
- ✅ Cover the blueprint create flow
- 🐛 Filter blueprint lists by operator dates
- 🐛 Stop sending the team in the blueprint create body
- 🐛 Wrap single blueprint responses in the data envelope again
- 🐛 Keep space-specific settings out of a blueprint
- ✨ Add the API for blueprints without a team
- 🐛 Let a blueprint snapshot a space from another team
- 🔒 Authorize the blueprint a new space is created from
- 🐛 Resolve blueprint permissions through the team hierarchy
- 🚸 Open header and team navigation in a new tab
- ✨ Duplicate a content entry in place
- 🚸 Keep single blocks out of reach once they exist
- 🐛 Stop two overlapping creates from taking the same slug
- 🚸 Lock the create button while the entry is being created
- ⬆️ Bump versions
- 🐛 Stop a saved block from counting as unsaved
- 🚸 Offer keep editing, discard or save when leaving unsaved changes
- 🚸 Open a new block instead of returning to the overview
- 🚸 Open the combobox list on click
- 🚸 Remove a field's asset without confirming first
- 🐛 Derive the URL scheme from APP_URL, not APP_ENV
- Bump actions/attest-build-provenance from 4.1.1 to 4.2.2

## [v2026.8.25-1571e931] — 2026-8-25

- ⬆️ Bump versions
- 🌐 Pick the initial language from the browser
- 🐛 Show the singular when an invite expires tomorrow
- 🚸 Lead invited users to sign up, not log in
- ✨ Mail an invite in the invitee's own language
- 🐛 Localize the relative dates in translated mails
- 🌐 Translate the notification mails into every supported language

## [v2026.8.25-a7f7adbf] — 2026-8-25

- 📝 Add a best practices guide on designing blocks with atomic design
- 📝 Rewrite the user guide for a non-technical audience
- 📝 Document field plugins, team SSO, and the missing env keys
- 🐛 Make generated schemas independent of parse order
- 🐛 Keep tall dialogs inside the viewport
- ⬆️ Bump versions
- 📝 Note the invitation language in the space people docs
- 🐛 Give generated list endpoints and enums a real schema
- ✨ Let inviters pick the language of an invitation

## [v2026.8.24-3a0a1af4] — 2026-8-24

- ⬆️ Bump versions
- 🚸 Dismiss password-manager overlays on login
- 🐛 Drop removed keys when a focused item is updated

## [v2026.8.19-61b6c9e1] — 2026-8-19

- 📝 Document the grid round trip and batched saves
- ♻️ Use the shared space authorization helpers in mass edit
- 🚸 Confirm hidden edits when a language is dropped
- 🔒 Hide save & publish without the publish ability
- 🚸 Send large mass-edit saves in batches and keep failed cells
- 🐛 Round-trip mass-edit grid exports without dropping cells
- ⚡️ Load mass-edit grid rows without an N+1 per content
- ⚡️ Resolve nested block fields without walking every nesting path
- ✅ Register massEdit in the space resource set fixture
- ✨ Add mass content editing
- 🐛 Keep a content tree rename alive once the field is clicked

## [v2026.8.18-3a365362] — 2026-8-18

- ✅ Give guard navigation fixtures a normalized query
- 💄 Draw connector guides and a real drop line in the content tree
- 🐛 Honor a folder's manual child sort when repositioning content
- 🐛 Fix latent renaming bug
- 🔒 Give invites their own rate limiter
- 🔒 Lock the content row inside the publish transaction
- 🐛 Keep image previews after an upload completes
- 🐛 Apply external editor docs the schema cannot parse
- ⚡️ Stringify snapshot dirty state lazily again
- 🐛 Keep language switches from carrying or duplicating drafts
- ⚡️ Stop stringifying the editor document on every keystroke
- 🔒 Open preview tabs without an opener
- 🐛 Revoke upload preview URLs when the dialog closes
- 🔒 Throttle invite create and resend
- 🐛 Compare content versions under a row lock
- 🐛 Keep dirty language edits from saving onto another version
- 🔒 Harden login redirects and fail closed while auth is loading
- 📝 Document that delivery tokens stay plaintext by design
- ⬆️ Bump versions

## [v2026.8.18-2a8bf24f] — 2026-8-18

- 💄 Draw connector guides and a real drop line in the content tree
- 🐛 Honor a folder's manual child sort when repositioning content
- 🐛 Fix latent renaming bug
- 🔒 Give invites their own rate limiter
- 🔒 Lock the content row inside the publish transaction
- 🐛 Keep image previews after an upload completes
- 🐛 Apply external editor docs the schema cannot parse
- ⚡️ Stringify snapshot dirty state lazily again
- 🐛 Keep language switches from carrying or duplicating drafts
- ⚡️ Stop stringifying the editor document on every keystroke
- 🔒 Open preview tabs without an opener
- 🐛 Revoke upload preview URLs when the dialog closes
- 🔒 Throttle invite create and resend
- 🐛 Compare content versions under a row lock
- 🐛 Keep dirty language edits from saving onto another version
- 🔒 Harden login redirects and fail closed while auth is loading
- 📝 Document that delivery tokens stay plaintext by design
- ⬆️ Bump versions

## [v2026.8.13-13524779] — 2026-8-13

- 🏗️ Regenerate auto-import declarations
- 💄 Add missing table empty states
- 🚸 Guard unsaved changes in the block editor
- ✨ Add a keyboard shortcut registry and app-wide navigation
- ⬆️ Bump versions
- 🚸 Improve session timeout experience

## [v2026.8.12-ea491530] — 2026-8-12

- 🐛 Fix live preview for a focused block

## [v2026.8.12-91983492] — 2026-8-12

- 🐛 Fix build: drop UploadError re-export from useFileUpload

## [v2026.8.12-0b381da3] — 2026-8-12

- ⬆️ Bump versions
- ♻️ Extract generic Import/Export dialogs
- ♻️ Extract a CRUD composable factory and a query-key generator
- ♻️ Share list-table query state via useTableQueryState
- ♻️ Extract shared content editor page wiring
- ♻️ Unify the import/export driver stacks on a shared base
- ♻️ Deduplicate XHR uploads and asset backfills
- ♻️ Drop hand-rolled destroy try/catch, unify space context & per_page clamps
- ♻️ Collapse repetitive space-migration table copies
- ♻️ Consolidate space authorization into a helper and a base policy
- 🔥 Drop dead code and share the delivery content lookup

## [v2026.8.11-68245eba] — 2026-8-11

- 📝 Document custom posters for arbitrary assets
- ✨ Surface custom asset thumbnails across the UI
- 🐛 Enrich share thumbnails with full_path server-side
- ✨ Allow custom posters on any non-image asset, reversibly

## [v2026.8.11-eb4fb8bd] — 2026-8-11

- 🐛 Fix inert Switch bindings in the automations UI

## [v2026.8.11-835b0a1c] — 2026-8-11

- ✨ Add an automations guide to the native MCP server
- ✨ Reconcile system roles during b10cks:upgrade
- 📝 Document content actions and the role sync command
- ✨ Trigger manual automations from the content tree
- 🐛 Fix preview bridge live-update races

## [v2026.8.10-cf0e7ac1] — 2026-8-10

- 📝 Regenerate the management OpenAPI spec
- ✨ Publish a new language version without saving it first
- ⬆️ Bump CI actions and PHP/JS dependencies

## [v2026.8.10-44b30b98] — 2026-8-10

- 🐛 Stop draft saves from taking live content off the delivery API

## [v2026.8.10-d2c56545] — 2026-8-10

- 🔥 Delete the dead presence-peek composable
- 🚚 Collapse bulk data-entry broadcasts into one content-changed event
- 📶 Arm the reconnect catch-up on fast socket drops too
- 🔇 Stop broadcasting saves back to the client that made them
- 🐛 Treat broadcast patches as an overlay, not a substitute for refetch
- 🐛 Check truncated slug candidates against the DB, not the LIKE prefetch
- 🐛 Exempt public share endpoints from CSRF
- 🔒 Move space broadcast channels behind their auth guards
- 🌐 Auto-update the public share page over a token-named channel
- 🤝 Live-update asset collections, packages and shares in the space UI
- 📡 Extend live updates to data sources, block templates and content lists
- 🚀 Patch caches from broadcasts instead of refetching
- ⚡ Memoize the per-save parent sort-field lookup in ContentUpdated
- 📶 Catch up space queries after a socket drop
- 🗑️ Wire content:deleted into the tree, drop the dead presence event
- 🔤 Expand umlauts in slugs via one shared, language-aware normalizer
- 🗃️ Widen content slugs from 70 to 75 characters
- 📝 Close the last two open findings in the sweep record
- ✅ Land the frontend test suite and the fixes it surfaced
- 👷 Enforce typecheck and linting in CI
- 🏷️ Fix the remaining type errors across components and pages
- 🏷️ Align the ambient and API resource types with the backend
- 🏷️ Type the shared form, table and select primitives
- 🔥 Drop the dead Nuxt image provider
- 🐛 Fix shadowed identifiers and a clobbered maxlength
- 🐛 Return last_used_at on personal access tokens
- ➕ Add qrcode types and pin a single prosemirror-model
- ♿️ Label icon-only buttons and make click targets keyboard-operable
- 🏷️ Restore global ambient types and type the i18n composer
- ➖ Remove the unused @tanstack/vue-table dependency
- 🐛 Apply assorted backend hardening quick wins
- 🐛 Stop long-running jobs from being re-dispatched mid-flight
- 🔒 Sanitize block preview titles and lock down the preview bridge
- 🥅 Report unhandled exceptions to PostHog error tracking
- 🌐 Sync the German locale with the English key set
- 🔒 Enforce delivery-token abilities and gate drafts behind preview
- 🔒 Keep a stale tenant space from leaking across Octane requests
- 🐛 Open content transactions on the space connection
- 📝 Fold the deleted v2026.7.29-739eae81 changelog entry into the shipped release
- Bump actions/cache from 4.3.0 to 6.1.0
- Bump docker/login-action from 3.7.0 to 4.6.0
- Bump softprops/action-gh-release from 2.6.2 to 3.0.2
- Bump docker/setup-buildx-action from 3.12.0 to 4.2.0
- Bump docker/build-push-action from 6.19.2 to 7.3.0

## [v2026.7.29-80aae291] — 2026-7-29

- ✅ Fake the Vite manifest in the app-shell payload test
- 👷 Key the test-suite concurrency group on the calling workflow
- 📝 Fix the CACHE_STORE key and pin advice in the self-hosting docs
- 👷 Gate the production deploy on the test suite
- 🔒 Fix self-hosting blockers and gate the release on tests
- 📝 Ready the README, docs and community files for launch
- 👷 Pin workflow actions and attest the release artifacts
- 🔒 Harden the installer, compose defaults and the setup endpoint
- ✨ Close self-hosted registration once the first account exists
- 📝 Document the get.b10cks.com one-line install
- 🐛 Fix second-pass self-hosting review findings
- 👷 Add the get.b10cks.com installer and GHCR release mirror
- 🐛 Scope the transfers disk root to the local driver
- 🐛 Harden self-hosting review findings
- 🐛 Serve /setup outside the web middleware group
- 📝 Document the self-hosted distributions and edition configuration
- 👷 Publish Docker Hub image + webhost package on release tags
- 📦 Add webhost release package script and cron-driven queue draining
- 🐳 Add self-host Docker entrypoint, compose stack and env template
- ✨ Make the mail footer imprint edition-aware
- ✨ Support a local transfers disk with signed app-served downloads
- ✨ Provision shared-profile space databases without admin privileges
- ✨ Add b10cks:setup installer with profiles and HTTP /setup endpoint
- ✨ Add plans:setup --self-hosted preset
- ✨ Add feature flags to the SPA config and make realtime optional
- ✨ Add edition gate for SaaS-only billing surface

## [v2026.7.29-5acd0668] — 2026-7-29

- 🔒 Run the container as an unprivileged app user
- ✨ Apply block templates when adding on the canvas
- ⬆️ Bump versions

## [v2026.7.28-6d2a2bd6] — 2026-7-28

- 🔒 Harden ilum media delivery and expand its coverage
- 📝 Document media delivery, poster frames and IMAGE_* configuration
- ✨ Add range-aware media delivery and poster API to ilum

## [v2026.7.28-4e221629] — 2026-7-28

- 📝 Document the breadcrumb endpoint
- ✨ Serve content breadcrumbs from the delivery API
- 🐛 Honor a resource collection's wrapper in the generated spec

## [v2026.7.28-85571bb8] — 2026-7-28

- 📝 Document field plugins, named sitemaps, and the wider MCP catalog
- ✨ Bring the MCP surface on par with the management API

## [v2026.7.28-46c5d190] — 2026-7-28

- 🐛 Widen audit_logs.hash to fit HMAC-SHA256 hashes
- 🐛 Build MCP sub-requests on APP_URL so TrustHosts accepts them
- 👷‍♂️ Improve deployment

## [v2026.7.28-4b1353ef] — 2026-7-28

- ✨ Named per-type sitemaps with database-side pagination
- 🐛 Set fix name for index

## [v2026.7.28-eef36fcd] — 2026-7-28

- 💡 Update self hosting docs with new ENV
- ⚡️ Absorb the publish stampede with an origin micro-cache
- ⚡️ Skip redundant space reconnects and usage-row hydration
- ⚡️ Cache LemonSqueezy invoice listings for five minutes
- ⚡️ Validate and prefetch bulk-created contents in one pass
- ⚡️ Walk content trees level by level
- ⚡️ Keep version payloads out of release listings
- ⚡️ Stream data exports and chunk imports
- ⚡️ Push member directory filtering and paging into SQL
- ⚡️ Look up linked assets in the database, not in PHP
- ⚡️ Clamp redirect page size and index icons.updated_at
- ⚡️ Drop relation loads the delivery resolver redoes anyway
- ⚡️ Batch-resolve search hits on the delivery API
- ⚡️ Resolve mgmt content lists once per page
- ⚡️ Batch owner lookups when listing audit logs
- ⚡️ Increment usage stats instead of recounting the period
- ⚡️ Hash audit logs with an HMAC instead of bcrypt
- 🔒 Require a second factor to mint an API token
- ⚡️ Remember resolved link families for the request
- ✅ Stop the data source factory rolling a dice for is_active
- 🔒 Escape the heading row of CSV exports too
- 🔒 Delete avatars from the disk they are written to
- 🔒 Pin webhook connections to the addresses the SSRF guard approved
- 🔒 Store avatars and icons by their content, on the public disk
- 🔒 Validate environment URLs, and stop dropping settings that had no rule
- 🔒 Keep unpublished entries out of relation and link expansion
- 🔒 Require a consented membership before a team IdP may assert an address
- 🔒 End other sessions on a password change, and leave API tokens alone
- 🔒 Re-authenticate and throttle the two-factor management endpoints
- 💡 Regenerate docs
- ⬆️ Bump versions
- 🐛 Order the comment listing deterministically
- ✅ Update the broadcast payload tests to the menu-shaped payload
- 🔒 Keep unpublished entries out of the published delivery scope
- 🔒 Close a set of smaller credential and upload exposures
- ✅ Cover OutboundUrlGuard, and normalize IPv4-in-IPv6 before filtering
- 🔒 Keep space.update out of AI settings
- 🔒 Serve icon SVG inert
- 🔒 Throttle image delivery and count frames in the pixel guard
- 🔒 Neutralize formula injection in CSV and XLSX exports
- 🔒 Require proven email ownership before linking a social profile
- 🔒 Throttle two-factor and step-up verification attempts
- 🔒 Revoke API tokens on logout and password change
- 🔒 Authorize the block folder endpoints
- 🔒 Escape absolute URLs in the handlebars image helper
- 🔒 Keep the field-plugin iframe sandbox opaque
- 🔒 Run MCP tool calls as the calling user, not a shared admin token
- 🐛 Fix two authorization calls that always threw
- 🔒 Record the impersonator server-side and fix leaving impersonation
- 🔒 Actually enforce email verification
- 🔒 Scope the SAML email fallback to the provider's own team
- 🔒 Trust only configured hosts and proxies, and set security headers
- 🔒 Stop serving the private storage disk over HTTP
- ✨ Add heatmap to dashboard
- 🚸 Better handled expired sessions
- 👔 Harden serial field
- 🐛 Harden serial fields: post-create edits, duplication, moves
- ✨ Add serial fields: auto-generated content identifiers

## [v2026.7.22-6077c32f] — 2026-7-22

- ⬆️ Bump versions
- 🐛 Handle larger content.updates with pusher

## [v2026.7.21-82efd522] — 2026-7-21

- ✨ Add native MCP server for the Management API

## [v2026.7.20-be93bbe8] — 2026-7-20

- 💄 Clarify simple vs. structured data source setup
- ✨ Add shaped data source entries
- 📝 Regenerate mgmt OpenAPI spec for blocks/sync
- ✨ Add bulk block schema sync endpoint
- ✨ Harden team membership and add team details management
- 💡 Improve docs
- ✨ Add agency payment proposals and free-plan downgrade
- 💄 Polish subscription & usage settings UI
- ✨ Harden subscription system for production
- 👔 Merge invitations and members into one UX
- ✨ Add field plugins

## [v2026.7.16-091889c7] — 2026-7-16

- 👷‍♂️ Fix changelog
- ⬆️ Bump versions
- 💫 Improve sidebar sizing animation
- ⚡️ Vue-performance improvements

## [v2026.7.15-fa3c2b1c] — 2026-7-15

- 💫 Add animated icons
- ⬆️ Bump versions
- 💄 Improve RTE input

## [v2026.7.15-e01cb21e] — 2026-7-15

- ✨ Add onboarding guide for new spaces
- 💄 Improve theme
- 🐛 Fix test rot and the production bugs it was hiding
- ✨ Sync system roles from config on demand
- 🐛 Fix "Space not found" on broadcast events

## [v2026.7.14-fd53335d] — 2026-7-14

- ⬆️ Bump versions
- 💡 Improve docs

## [v2026.7.13-472ee9d6] — 2026-7-13

- 👷‍♂️ Fix docs build hang: restore specs clobbered by composer, make docs non-fatal

## [v2026.7.13-51ce183a] — 2026-7-13

- 👷‍♂️ Improve build workflow with vite press

## [v2026.7.13-651a9fc6] — 2026-7-13

- 🐛 Make doc CTAs absolute

## [v2026.7.13-4ad1de9d] — 2026-7-13

- 👷‍♂️ Publish docs in s3 bucket

## [v2026.7.13-423d4ba2] — 2026-7-13

- ⬆️ Bump versions
- 💡 Prepare docs
- ✨ Add asset collections & DAM sharing

## [v2026.7.12-ba8404e3] — 2026-7-12

- 🩹 Fix publishing
- 💄 Improve font in AlertDialog

## [v2026.7.12-e4f8fc87] — 2026-7-12

- 🐛 Fix clicking an item in the filtered content tree
- 🐛 Clear field dirty state when reverted to clean value
- 🚸 Allow multiline edits in data source entries

## [v2026.7.12-d7f7c3a4] — 2026-7-12

- ⚡️ Use system ui font
- ⬆️ Bump versions
- 🚸 Improve versions empty state
- 🚸 Improve avatar and access denied
- 🍱 Improve icons empty placeholder
- 💄 Fix redirects search bar appearance
- 💄 Fix ugly wrap in block detail header

## [v2026.7.12-c9a7dae1] — 2026-7-12

- 🧱 Reduce bundle size
- 💄 Improve TeamSelector in Appheader
- 🌐 Add loading and localization translation keys
- ✨ Add loading skeletons and dim-on-refetch states
- ♻️ Adopt Button loading prop across dialogs and forms
- ♻️ Replace hand-rolled spinners with Spinner component
- ✨ Add Spinner component and Button loading state
- ⚡ Add query caching, route/hover prefetch and faster navigation
- ✨ Add copy-source-text button to localization editor
- ✨ Add editable HTML classes to rich-text blocks
- 🐛 Use advanced range/date filter operators in RedirectFilter
- ✨ Add content translation import/export
- ✨ Unify external & internal link editing in the richtext toolbar
- ✨ Add fine-grained richtext config, Word paste cleanup & list styles
- 🐛 Fix translation preview pushes to match the site SDK contract
- ✨ Route visual-editor edits into the translation draft
- ✨ Add live collaboration to the translation editor
- 🐛 Fix block sub-field diff review findings
- ✨ Render typed sub-field diffs inside block item entries
- ✨ Sort folder children by first-level content fields
- ✨ Add per-content child sorting for content trees
- 🐛 Fix field diff review findings
- ✨ Add schema-aware diffs for all field types in version history
- 🐛 Fix rich text diff review findings
- ✨ Add proper rich text diff to content version history
- ✨ Apply block-defined default values when creating content
- ✨ Add content cache settings with TTL, tags and webhook delivery
- 💬 Add missing translations
- 👔 Extend preview URLs with flexible site locales
- ✨ Implement fuzzy search in content tree
- 🔒 Fix AI rights for content managments
- ⚡️ Drop redundant indexes to cut write overhead
- ⚡️ Add navigation indexes for content/asset filters
- ⚡️ Trim + paginate content version history query
- ⚡️ Keep searchable_content LONGTEXT out of delivery reads
- ⚡️ Add unique index on tokens.token for delivery lookups
- ⚡️ Use exists() over count()>0 in folder delete guards
- ⚡️ Drop per-keystroke deep-watch + deepClone in block editors
- ⚡️ Cut asset-manager selection/render churn
- ⚡️ Keep previous page data on paginated asset/icon queries
- ⚡️ Cut the content editor's per-keystroke stringify storm
- ⚡️ Key itemTrailIndex off a structure version, not a deep tree walk
- ⚡️ Stop TiptapEditor double-stringifying the doc per prop update
- ⚡️ Bundle lucide/flag icon collections instead of runtime API
- ⚡️ Make content menu get-children O(1) via memoized index
- 👔 Allow regional price codes like US-USD
- 🚸 Increase preview image size

## [v2026.7.8-b7cb2abb] — 2026-7-8

- 👔 Improve multi assets selection

## [v2026.7.8-87ce209c] — 2026-7-8

- 👔 Revert to single click action in AssetGrid
- 👔 Improve comments with live whisper

## [v2026.7.8-e434a6f1] — 2026-7-8

- 👔 Improve live collaboration dirty changes
- 🚸 Further improve image quality
- 🔧 Adapt default qualities
- 💄 Improve dirty indicator style

## [v2026.7.8-e2096e05] — 2026-7-8

- 👔 Improve live collaboration on content

## [v2026.7.8-7ab58350] — 2026-7-8

- 🚸 Improve preview quality in detail

## [v2026.7.8-9ec1f13d] — 2026-7-8

- 👔 Improve asset dialog
- 🚸 Improve image clearity in AM
- ⬆️ Bump versions
- 👔 Add block preview
- 👔 Fold hourly usage rows into single rows per day

## [v2026.7.7-807b07af] — 2026-7-7

- ⬆️ Bump versions
- 🩹 Fix lingering currentSpace issues
- ⬆️ Upgrade to php@8.5
- 👔 Auto-rotate exif images

## [v2026.7.6-d458602f] — 2026-7-6

- ⬆️ Bump versions
- 👔 Improve content validation

## [v2026.7.6-fdc7dc27] — 2026-7-6

- 👔 Use CommandPalette for add new block
- ✨ Allow renaming a schema field key
- 🐛 Fix v-model sync, dead-end states & a11y in SearchFilter
- 🐛 Import useFieldClipboard explicitly in SchemaEditor
- ✨ Duplicate and copy/paste schema fields across blocks
- ✨ Add changes/preview toggle to block version history
- ✨ Show where a block can be nested or referenced
- 🐛 Remove deleted block tags from blocks' tag arrays
- ✨ Finder-style selection & bulk actions in asset manager

## [v2026.7.3-5859c8de] — 2026-7-3

- ⚗️ Try to improve backfill in production

## [v2026.7.3-f142627f] — 2026-7-3

- 👔 Improve asset color detection

## [v2026.7.3-9ff7f3c2] — 2026-7-3

- 🚸 Improve overflowing issues
- 👔 Harden color and a11y extraction

## [v2026.7.3-bb26607e] — 2026-7-3

- ⬆️ Bump versions
- ✨ Add a11y image meta data and dominant color

## [v2026.7.2-128fac09] — 2026-7-2

- 🩹 Fix icon issues

## [v2026.7.2-6b767c75] — 2026-7-2

- 🐛 Commit icon files hidden by a broken global gitignore rule
- ✨ Add icon-set import UX to the icon manager
- ✨ Add Iconify icon-set import API for spaces
- 🩹 Introduce SubscriptionStatus enum as billing status source of truth
- 🧹 Remove unused frontend dependencies
- 🔒 Split CORS: open public delivery API, lock down management API
- 🔒 Guard image processing against decompression bombs
- 🔒 Harden icon CSS params and constrain ilum name segment
- 🔒 Stop account enumeration on one-time-token endpoints
- 🩹 Restore currentSpace after space-scoped services run
- ⏪ Revert CORS allowlist — delivery API serves unknown tenant origins
- ✅ Add tenant-isolation regression tests
- 🩹 Cap per_page on list endpoints to bound query cost
- 🩹 Fix QueuedJob failure semantics, tenant leak and runtime env()
- ⚡ Stream backups and drop a per-row query in space migration
- ⚡ Add indexes for redirect lookups and cross-space identity
- 🔒 Block SSRF, webhook replay, token log leak and invite over-disclosure
- 🔒 Restrict CORS to an allowlist and throttle OTP login
- 🔒 Sanitize CMS-controlled markup in the editor UI
- 🔒 Block active-content uploads and harden asset delivery
- 🔒 Enforce tenant isolation on space-scoped routes

## [v2026.7.1-a99b5b13] — 2026-7-1

- 👔 Allow to define a stroke width

## [v2026.7.1-86295515] — 2026-7-1

- 🩹 Fix video thumbnail delivery

## [v2026.7.1-5fa2bb1a] — 2026-7-1

- ✨ Add asset versioning and rights management

## [v2026.7.1-c67f001e] — 2026-7-1

- 🚸 Streamline asset manager UX
- 🐛 Fix asset manager issues

## [v2026.6.30-6f99ea4b] — 2026-6-30

- 👔 Further improve the asset manager

## [v2026.6.30-0e2f749b] — 2026-6-30

- 👔 Improve Asset Manager
- 🚸 Handle video assets better

## [v2026.6.30-53a71970] — 2026-6-30

- ⬆️ Bump versions
- ✨ Add price field

## [v2026.6.29-4c95e2a] — 2026-6-29

- 🐛 Fix issues identified in error log

## [v2026.6.29-6fe57f1] — 2026-6-29

- ⬆️ Bump versions
- 🩹 Improve dirty detection

## [v2026.6.29-ae74f30] — 2026-6-29

- 🩹 Fix dirty detection

## [v2026.6.29-654f909] — 2026-6-29

- 🩹 Fix saving issue

## [v2026.6.29-0eede65] — 2026-6-29

- 👔 Improve icon handling
- ♻️ Fix import issues
- 🚸 Simplify sidebar
- ⬆️ Bump versions
- ♻️ Extract shared AI-stream, Iconify & notification frontend modules
- ♻️ Harden AI drivers & de-duplicate stream controllers
- ✨ Improve AI system prompts and fix Bedrock system prompt
- ✨ Stream all AI features with fail-closed quota & coded error UX
- ✨ Add in-app notifications with read-gated email fallback
- ✨ Add geo coordinates field type
- ✨ Make Teams Management production-ready
- ✨ Add icon registry field with Iconify integration
- ✨ Broadcast space model changes via Reverb for real-time cache invalidation
- ✨ Detect and handle content version conflicts on save
- 🩹 Fix teams and spaces dropdowns
- 🌍 Add missing translations to i18n files
- ✨ Implement content sorting
- 🔒 Fix roles
- ✨ Track historic subscription data
- ✨ Add proper date range filter to audit log
- ⬆️ Bump versions
- 👔 Handle space subscriptions
- 👔 Improve handling of malformed ilum request

## [v2026.6.19-0e60a54] — 2026-6-19

- 👔 Allow to actually translate date fields

## [v2026.6.19-b78f295] — 2026-6-19

- 👔 Allow date fields to be translated

## [v2026.6.18-3cb23c6] — 2026-6-18

- 👔 Further improve translation handling
- 👔 Improve translation overlay handling in data API

## [v2026.6.17-690a67d] — 2026-6-17

- 👔 Improve content filtering for canonicals

## [v2026.6.17-1ad5f73] — 2026-6-17

- ✨ Add canonical_id and canonical_parent_id as content filter

## [v2026.6.17-7fc0a93] — 2026-6-17

- 👔 Improve content field localization
- 🐛 Fix verification resend

## [v2026.6.17-f6048e3] — 2026-6-17

- ✨ Handle orphaned translated content

## [v2026.6.16-aa67189] — 2026-6-16

- 🐛 Improve translation handling
- 🐛 Fix overflow for multi assets

## [v2026.6.15-0d79744] — 2026-6-15

- 👔 Handle language overlay via id

## [v2026.6.15-2f90cd2] — 2026-6-15

- 👔 Adapt slug handling for translated content
- ⚡️ Improve sitemap generation

## [v2026.6.10-6e7eed8] — 2026-6-10

- ✨ Add import/export to data entries
- 👔 Improve RTE experience
- ✨ Allow to filter for missing data entries translations
- 👔 Improve rich text search indexing
- 🐛 Fix data entries translation not handling all

## [v2026.6.10-79f7571] — 2026-6-10

- ✨ Add quick publish action to content tree

## [v2026.6.9-9d34e47] — 2026-6-9

- ✨ Allow to use params with internal links

## [v2026.6.8-6ecd148] — 2026-6-8

- ⬆️ Bump versions
- 🚸 Improve multi assets UX
- 🚸 Add padding to prevent AI overlap

## [v2026.6.7-678e1f4] — 2026-6-7

- 🚸 Improve Link handling for emails

## [v2026.6.6-0dd9fc6] — 2026-6-6

- 🐛 Fix content publish/unpublish triggers: use wasChanged/getOriginal
- 🔖 Release v2026.6.6-f212e59
- ✨ Add content.published and content.unpublished automation triggers
- 🐛 Fix boot-time circular instantiation in BroadcastsModelEvents trait
- 👔 Fix PHP 8.4 deprecation: explicit nullable type in Action value object
- 👔 Fix rebase: remove incompatible laravel-finite dep, add navigation i18n keys
- ✨ Add automations engine
- 👔 Improve redirects import

## [v2026.6.6-f212e59] — 2026-6-6

- ✨ Add content.published and content.unpublished automation triggers
- 🐛 Fix boot-time circular instantiation in BroadcastsModelEvents trait
- 👔 Fix PHP 8.4 deprecation: explicit nullable type in Action value object
- 👔 Fix rebase: remove incompatible laravel-finite dep, add navigation i18n keys
- ✨ Add automations engine
- 👔 Improve redirects import

## [v2026.6.6-f88ea97] — 2026-6-6

- 👔 Handle local links within richtext

## [v2026.6.6-29d32a6] — 2026-6-6

- 🐛 Dedupe prosemirror to avoid issues

## [v2026.6.5-3614cc8] — 2026-6-5

- 🐛 Correctly handle unsaved watcher
- 🐛 Correctly build the history preview URL
- 🐛 Fix the diff history view

## [v2026.6.5-d865cf9] — 2026-6-5

- ✨ Allow to reduce resultset with take or except query params
- ✨ Allow to sort contents against a content field

## [v2026.6.5-ff44cca] — 2026-6-5

- 🐛 Another use of parent_id in slug uniqueness validation

## [v2026.6.5-751095d] — 2026-6-5

- ⬆️ Bump versions
- 🐛 Use parent_id in slug uniqueness validation

## [v2026.6.5-db2b5eb] — 2026-6-5

- 🐛 Disable trim text

## [v2026.6.5-4189bd0] — 2026-6-5

- 🐛 Don't trim text from tiptap
- 🐛 Remove whitespace preserve

## [v2026.6.5-54d1338] — 2026-6-5

- 🐛 Preserve whitespace in TipTap

## [v2026.6.3-21848f9] — 2026-6-3

- 🧱 Switch to a single instance reverb setup

## [v2026.6.3-240dc7e] — 2026-6-3

- 🔧 Fix crashes

## [v2026.6.3-7bd8554] — 2026-6-3

- 🔊 Log php errors

## [v2026.6.3-dbdab5a] — 2026-6-3

- 🔊 Use log level warn for more output

## [v2026.6.3-92699bf] — 2026-6-3

- ⬆️ Bump versions

## [v2026.6.2-1266b10] — 2026-6-2

- ⬆️ Bump versions
- 👔 Handle richtext translation values
- 💡 Add madewithvue badge

## [v2026.5.30-55a4f58] — 2026-5-30

- 🐛 Prevent empty defaults on tree operations

## [v2026.5.30-e526f3f] — 2026-5-30

- 👔 Improve meta tags generation

## [v2026.5.29-a98862f] — 2026-5-29

- ⬆️ Bump versions
- 🐛 Fix creating content from templates
- 🐛 Fix option field validation
- 🚸 Improve MultiAssets
- 🚸 Remember last folder locations for asset selection

## [v2026.5.26-dc50492] — 2026-5-26

- 🩹 Use crop=fit for asset detail dialog

## [v2026.5.24-eabcbb6] — 2026-5-24

- ✨ Implement data entries translations
- ⬆️ Bump versions

## [v2026.5.17-50ab758] — 2026-5-17

- ⬆️ Bump PHP versions

## [v2026.5.17-13132f8] — 2026-5-17

- ⬆️ Bump versions
- ⬆️ Bump versions

## [v2026.5.7-c13cdca] — 2026-5-7

- ⬆️ Bump versions
- 🩹 Fix redirect

## [v2026.5.6-50f3f41] — 2026-5-6

- ⬆️ Bump versions
- 👔 Redirect to app.url if otherwise reached web frontend

## [v2026.5.6-2889a35] — 2026-5-6

- 👔 Expose external_id in content api
- 👔 Allow to manage external_id

## [v2026.5.6-aca0e4f] — 2026-5-6

- ⬆️ Bump versions
- 🐛 Prefix external_id with table

## [v2026.5.4-b08b646] — 2026-5-4

- 👔 Link to software sites
- 🍱 Add marketing assets
- ⬆️ Bump versions

## [v2026.5.1-413e08e] — 2026-5-1

- 🔧 Increase sensible defaults for images

## [v2026.5.1-d187b6d] — 2026-5-1

- ⬆️ Bump versions
- 🔧 set sensible defaults for image qualities

## [v2026.4.29-c02b4f8] — 2026-4-29

- 🧑🏻‍💻 Improve example .env
- 💡 Address pitfalls for local development in readme
- 🗃️ Make role_id nullable to accomodate `nullOnDelete`

## [v2026.4.28-39d6e21] — 2026-4-28

- 🔧 Rename echo host

## [v2026.4.28-71c650f] — 2026-4-28

- ⬆️ Fix versions

## [v2026.4.28-b868cd6] — 2026-4-28

- ⬇️ downgrade versions

## [v2026.4.28-7d3e979] — 2026-4-28

- 🔧 use correct public host
- ⬆️ Bump versions
- 💡 Improve readme

## [v2026.4.26-90bce68] — 2026-4-26

- 🐛 Resolve translated slugs correctly

## [v2026.4.26-d18dad6] — 2026-4-26

- 👔 Use system prompt for each AI interaction
- 🚸 Prevent default values spill into new localization
- 🚸 Fix conten tree padding/overlap
- ⬆️ Upgrade to Laravel v13
- ✨ Add SAML2 auth self service

## [v2026.4.25-354a5b0] — 2026-4-25

- ⬇️ Downgrade vite due to build errors

## [v2026.4.25-24223ca] — 2026-4-25

- ⬆️ Bump versions

## [v2026.4.25-377078a] — 2026-4-25

- ✨ Add social logins

## [v2026.4.25-89b2a54] — 2026-4-25

- ⬆️ Bump versions
- ⬆️ Bump versions

## [v2026.4.22-b5134bd] — 2026-4-22

- 🩹 Fix publish date issue

## [v2026.4.21-c36a62b] — 2026-4-21

- 🚸 Improve Stats
- 🔧 Pass public ENV based config via laravel to vue

## [v2026.4.21-45b508c] — 2026-4-21

- ✨ Add provider specific notes and help menu
- ⬆️ Bump versions
- 👔 improve handlebars preview

## [v2026.4.19-f71a4f7] — 2026-4-19

- ⚡️ Improve canvas performance for large trees
- 🚸 Improve space icon

## [v2026.4.19-cea7c38] — 2026-4-19

- 🍱 Replace favicons
- ⚡️ Cache content-menu and reduce payload

## [v2026.4.19-f667c2b] — 2026-4-19

- 💄 Improve StatsCard
- 👔 Improve redirects management with add and import/export

## [v2026.4.18-88ddeb4] — 2026-4-18

- 🐳 Add redis as native php module

## [v2026.4.18-e71edb4] — 2026-4-18

- ✨ Add animate image support

## [v2026.4.18-538f006] — 2026-4-18

- 🩹 Fix some vips based transformations
- 👔 add lower case access control headers
- ⬆️ Bump versions

## [v2026.4.18-691bc1e] — 2026-4-18

- 👔 Improve content publishing and updating with inlined translation support
- 👔 Use fit as default operation if both width and height are supplied
- 👔 Add link localization and better localization validation

## [v2026.4.17-4ecba87] — 2026-4-17

- 👔 Response with the original if no transformations are supplied
- 👔 Expose the full_path from the actual asset

## [v2026.4.15-cecde37] — 2026-4-15

- Revert "⚡️ Send cache header for web response"

## [v2026.4.15-716ad8c] — 2026-4-15

- 👔 Improve ilum endpoints
- ⬆️ Bump versions
- ⚡️ Send cache header for web response

## [v2026.4.15-4acd831] — 2026-4-15

- ⬆️ Bump versions
- 👔 Get disk in image controller and pass down
- 👔 Expose more data from the merged asset
- 🐛 Improve block tag validation
- 👔 Allow to edit block tags
- 🚸 Hide icon from IconName if not present
- 🗃️ Harmonize content slug to max 70 chars
- 👔 Improve link validation and enrich email links
- ⚡️ Improve mysql indices for content management
- ⚡️ Reduce DB queries to 1 when saving content
- 🐛 Prevent storing of space settings when touching
- 👔 Improve for production-ready data

## [v2026.4.13-3a9c822] — 2026-4-13

- 💄 Improve UX for production data
- ✏️ Fix typo in tablename
- 🔧 Increase acceptable content size to 500mb
- 🐛 Fix folder validation in UpdateBlockRequest

## [v2026.4.12-8a2ce52] — 2026-4-12

- ⬆️ Bump versions
- 🚸 Improve UX of settings table add

## [v2026.4.9-0861ac9] — 2026-4-9

- ⬆️ Bump versions
- ✨ Improve SEO with advanced meta field and a sitemap API
- 💄 Improve stats rendering
- 👔 Prevent auto translation creation

## [v2026.4.7-259de17] — 2026-4-7

- 👔 Bump versions
- 👔 Improve meta and translation AI triggers

## [v2026.4.6-a72497c] — 2026-4-6

- ⬆️ Bump versions
- 🚸 Improve content validation feedback

## [v2026.4.4-f61b804] — 2026-4-4

- ✨ Add table block type

## [v2026.4.4-54a754f] — 2026-4-4

- 👔 Improve template-based block adding
- 🚸 Improve ContentHeader slots
- 👔 Adapt data source active flag handling
- ✨ Add multi options block type and allow to use data sets as source
- 🐛 Disable content tree horizontal scroll
- 🐛 Fix force deleting used assets
- ✨ Add space blueprints for reusable space setups
- 🚸 Prevent audit-log caching

## [v2026.4.3-472a6ae] — 2026-4-3

- ✨ Add basic space internal audit logs
- ✨ Handle asset usage tracking
- ✨ Extract and resolve content relations
- ✨ Allow to restrict child block types
- ⬆️ Bump versions

## [v2026.3.28-faafed2] — 2026-3-28

- 🐛 Fix focus fallback for assets

## [v2026.3.26-caaff06] — 2026-3-26

- ✨ Add ContextMenu to ContentTree
- ⬆️ Bump versions
- 👔 Improve Localization and fix some issues

## [v2026.3.24-353cde7] — 2026-3-24

- 🐛 Fix auth guard for new space

## [v2026.3.24-36ef892] — 2026-3-24

- 👔 Use a new ContentSelect for reference block

## [v2026.3.24-1c39792] — 2026-3-24

- 🔇 Remove console.log
- 📈 Identify user with posthog

## [v2026.3.24-edd2112] — 2026-3-24

- 👔 Improve blocks management
- 🎨 Apply oxmft code style
- ⬆️ Bump versions
- 🚸 Save page size for results
- 🐛 Fix missing icon
- 💄 Improve canvas node
- 🚸 Reduce flicker on comment
- 🚸 Allow to clear non reqired Options
- ✨ Add languages icon
- 🚸 Add translatable icon to block field summary
- 💄 Align checkbox
- 💄 Fix vertical scrollbar
- 🚸 Improve editor tab navigation
- 📝 Add SECURITY.md with security policy
- 🐛 Add auto imports
- 🚸 Small UX improvements in canvas

## [v2026.3.24-93122ea] — 2026-3-24

- 🐛 Fix changelog generation
- 💄 Remove spacing
- 💄 Auto hide scrollbars
- ⬆️ Bump versions
- 💄 Add glass effect to AiText
- 🔖 Release v2026.3.24-64ecd34
- 📝 Add changelog

## [v2026.3.24-655536e] — 2026-3-24

- 🚸 Improve canvas infinite area
- 🚸 Add canvas help
- 🚸 Improve Canvas keyboard interactions

## [v2026.3.24-4f02fb1] — 2026-3-24

- 💬 Improve DE translations
- 💄 Improve styling of canvas node
- 📝 Improve readme
- ✨ Implement space role management
- 🚸 Add default environment setting
- 🔧 always inject posthog

## [v2026.3.24-2b2fc28] — 2026-3-24

- 🚸 Add default environment setting

## [v2026.3.24-0fb494c] — 2026-3-24

- 🔧 always inject posthog
- 💬 Replace hardcoded labels with translations
- 🩹 Fix posthog init
- 🚸 Improve canvas infinite area
- 🚸 Add canvas help
- 🚸 Improve Canvas keyboard interactions
- 🚸 Improve content canvas
- 💄 Improve empty content placeholder
- 🐛 Fix Add dropdown item restrictions
- 🚸 Improve content tree & miscellaneous UI
- 🛂 Enforce RBAC in frontend
- ✨ Allow to filter contents by id
- ✨ Improve multiplayer undo/redo in canvas

## [v2026.3.23-24754b0] — 2026-3-23

- ✨ Allow to filter contents by id
- ✨ Improve multiplayer undo/redo in canvas
- ✨ Improve Canvas with undo/redo, collapse

## [v2026.3.22-b7026fa] — 2026-3-22

- 💄 Align conten tree icons
- 🚸 Improve content breadcrumbs
- 🚸 Hide comment button when empty
- 🚸 Improve multiplayer cursor accuracy

## [v2026.3.21-dc63de4] — 2026-3-21

- ✨ Multi-player content wizard editing

## [v2026.3.21-6cdafff] — 2026-3-21

- ⬆️ Bump versions
- ✨ Add content wizard

## [v2026.3.20-f0bdeed] — 2026-3-20

- ✨ Allow to force save with validation errors
- 🚸 Improve copying multiple items
- ⚡️ Improve contens fetching
- 🐛 Fix creating empty content
- 🐛 Handle content collection correctly

## [v2026.3.20-6943516] — 2026-3-20

- ⚡️ Improve contens fetching
- 🐛 Fix creating empty content
- 🐛 Handle content collection correctly
- 🐛 Fix test link spilling into code

## [v2026.3.20-34e54ce] — 2026-3-20

- 🐛 Fix creating empty content
- 🐛 Handle content collection correctly
- 🐛 Fix test link spilling into code
- 👔 Improve default language handling
- ✨ Handle space-only members

## [v2026.3.20-4afe94d] — 2026-3-20

- 👔 Improve search api
- 👔 Improve APIs and documentation
- ⬆️ Bump versions
- 🩹 Fix assignment of changed names

## [v2026.3.19-a0276ce] — 2026-3-19

- ✨ Allow to hide blocks
- ✨ Add placeholders to RTE
- 🙈 Hide local folder
- 👔 Improve AI harness
- 💄 Use 2x resolution for avatar
- 🔇 Remove console logs
- 🔒 Clear vue-query cache on logout
- ✨ Handle out of schema fields
- ✨ Add conditional fields and validation rules

## [v2026.3.18-1475266] — 2026-3-18

- ✨ Handle out of schema fields
- ✨ Add conditional fields and validation rules
- 💄 Improve readability
- ✨ Implement new I18n handling
- ✨ Allow to show content JSON
- 🚸 Improve sidebar UI with togglable extended state
- 🐛 Allow to migrate in production mode for space setup

## [v2026.3.17-d52318d] — 2026-3-17

- ⚗️ Switch to sync setup jobs
- 🔒 Prevent data api for archived spaces
- 🐛 Fix content serialization in UpdateContentFullSlugsJob

## [v2026.3.17-86afa2d] — 2026-3-17

- 🚸 Improve sidebar UI with togglable extended state

## [v2026.3.17-4d7f614] — 2026-3-17

- 🐛 Allow to migrate in production mode for space setup
- ⚗️ Switch to sync setup jobs
- 🔒 Prevent data api for archived spaces

## [v2026.3.17-0231a74] — 2026-3-17

- ✨ Allow to show content JSON
- 🚸 Improve sidebar UI with togglable extended state
- 🐛 Allow to migrate in production mode for space setup
- ⚗️ Switch to sync setup jobs
- 🔒 Prevent data api for archived spaces
- 🐛 Fix content serialization in UpdateContentFullSlugsJob
- ⚡️ Improve icon grid rendering
- 💄 Implement a light checkerboard
- 🐛 Prevent event bubbles in file uploads
- ⬆️ Bump versions
- 🩹 Fix token name create error
- 🐛 Prevent background color spilling in normal avatar

## [v2026.3.16-35ffe2b] — 2026-3-16

- 🐛 Prevent event bubbles in file uploads
- ⬆️ Bump versions
- 🩹 Fix token name create error
- 🐛 Prevent background color spilling in normal avatar
- 🩹 Prevent collapse for now
- ✨ Handle live updates
- 🐛 Ensure ContentTable is visible
- 🧑🏻‍💻 Allow it index all spaces
- 🚸 Move setttings around
- 🐛 Fix search indexing
- 🚸 Improve IconName
- 🐛 Improve expanding items
- 🚸 Use px values for sidebar and allow to collapse
- 💄 Improve space header
- ✨ Add content tree dragging

## [v2026.3.15-c2273c1] — 2026-3-15

- ✨ Add content tree dragging
- 🚸 Adapt Space rendering
- 💄 Adapt light mode
- 💄 Improve settings UI
- 👔 Handle default block

## [v2026.3.15-3828906] — 2026-3-15

- 🐛 Fix search indexing
- 🚸 Improve IconName
- 🐛 Improve expanding items
- 🚸 Use px values for sidebar and allow to collapse
- 💄 Improve space header
- ✨ Add content tree dragging
- 🚸 Adapt Space rendering
- 💄 Adapt light mode
- 💄 Improve settings UI
- 👔 Handle default block
- ✨ Allow to have folder specific meta fields for assets
- 👔 Improve asset handling
- 🐛 Ensure driver config is used for default storage
- ⬆️ Bump versions
- 💄 Adapt app header menu
- 🚸 Improve subscription badge

## [v2026.3.14-062b856] — 2026-3-14

- ⬆️ Bump versions
- 💄 Adapt app header menu
- 🚸 Improve subscription badge
- 💄 Improve team non access
- 🚸 Improve empty spaces
- 🍱 Add more stickers
- 🚸 Improve initial team selection
- ✨ Add forget password flow
- ✨ Handle global notifications
- 🚸 Improve email verification
- 💄 Improve the mail logo
- 🏷️ Fix type import
- 🚸 Improve space rendering with image and badge
- 👔 Improve invite UX and handling
- ✨ Implement role management

## [v2026.3.13-bbc54aa] — 2026-3-13

- ✨ Implement role management

## [v2026.3.13-5d51ee7] — 2026-3-13

- 🏷️ Fix type import

## [v2026.3.13-2a3493c] — 2026-3-13

- 🚸 Improve space rendering with image and badge
- 👔 Improve invite UX and handling
- ✨ Implement role management
- ✨ Implement multi-block copying

## [v2026.3.12-cf33b7b] — 2026-3-12

- ✨ Implement multi-block copying
- 💬 Adapt more links

## [v2026.3.12-9dc666e] — 2026-3-12

- 💬 Use language specific links
- ✨ Add plans and subscriptions
- ♻️ Support vid selection and widen asset handler param
- 🐛 Fix rv retrieval
- 👔 Allow advanced filtering for parent_id
- ♻️ Cleanup content fetch

## [v2026.3.11-f7eb48f] — 2026-3-11

- 🐛 Correctly save default language

## [v2026.3.11-a553054] — 2026-3-11

- 🐛 Fix isDirty evaluation
- 🚸 Allow to resize preview in responsive mode
- 🚸 Improve preview buttons
- 👔 Adapt language prefix strategy for preview

## [v2026.3.10-88e29ca] — 2026-3-10

- 💥 Switch full_slug strategy

## [v2026.3.9-b252d61] — 2026-3-9

- ⬆️ Bump versions
- ⬆️ Bump versions
- ✨Implement space migration
- ✨ Add space:delete command

## [v2026.3.6-c5fb98d] — 2026-3-6

- ✨ Add optional badge to space
- ⬆️ Bump versions
- 🚸 Smaller UX improvements
- ⬆️ Bump versions

## [v2026.2.20-1c5d9cd] — 2026-2-20

- 🚸 Improve AI UX
- 💄 Improve ContentTree actions
- 🚸 Prevent unnecessary guard
- 🩹 Fix update from preview

## [v2026.2.17-5bcdc4c] — 2026-2-17

- 🩹 Fix content retrieval for non published versions
- 🚧 Impement content tree AI
- 🚧 Improve content AI interaction
- 🚧 Initial content AI implementation
- 🍱 Add shacnui input-group

## [v2026.2.14-e66012a] — 2026-2-14

- 🚸 Improve versions interactions as link
- 🚸 Add proper dirty tracking for content
- 🩹 Fix team selection
- 👔 Add dedicated middleware to expose APP_VERSION as header
- 🐛 Normalize image baseURL and src path
- ⬆️ Upgrade to latest TipTap
- 🩹 Fix content routing, again
- ⚡️ Improve PWA assets
- 🎨 Apply code styles
- ⬆️ Bump various frontend dependencies
- 👔 Remove routing issues
- ⚰️ Remove further deprecated code from the nuxt port
- 🩹 Fix some routing issues due to the nuxt port
- 🧑🏻‍💻 Improve vue integration
- 🩹 Prevent overlapping router views
- 🙈 Ignore dev-dist
- 🐛 Prevent // in ilum URLs

## [v2026.2.14-cb71e29] — 2026-2-14

- 👷 Adapt vite app deployment

## [v2026.2.14-9cc9672] — 2026-2-14

- 👔 Remove routing issues
- ⚰️ Remove further deprecated code from the nuxt port
- 🩹 Fix some routing issues due to the nuxt port
- 🧑🏻‍💻 Improve vue integration

## [v2026.2.14-3fd917a] — 2026-2-14

- 🩹 Fix team selection
- 👔 Add dedicated middleware to expose APP_VERSION as header

## [v2026.2.14-1e8b291] — 2026-2-14

- 🐛 Normalize image baseURL and src path
- ⬆️ Upgrade to latest TipTap
- 🩹 Fix content routing, again
- ⚡️ Improve PWA assets
- 🎨 Apply code styles
- ⬆️ Bump various frontend dependencies
- 👔 Remove routing issues
- ⚰️ Remove further deprecated code from the nuxt port
- 🩹 Fix some routing issues due to the nuxt port
- 🧑🏻‍💻 Improve vue integration
- 🩹 Prevent overlapping router views
- 🙈 Ignore dev-dist
- 🐛 Prevent // in ilum URLs
- 👷 Adapt vite app deployment
- 👷 Sync vite app to S3 Bucket

## [v2026.2.13-dbda75f] — 2026-2-13

- ✏️ Fix casing of app.vue import
- 👷 Actuall install dependencies with bun
- 👷 Bundle frontend in build process
- ✨ Integrate vue frontend
- 🐛 Fix logout

## [v2026.2.10-c4373d3] — 2026-2-10

- ✏️ Fix typo in filename
- 🐛 Reintroduce broadcast authentication

## [v2026.2.10-4f69512] — 2026-2-10

- 🐛 Reintroduce broadcast authentication
- 🔒 Add stateful middleware to auth routes
- 🚑 Fix login issues
- ✨ Switch to laravel sanctum based auth. Drop support for the JWT approach
- 👔 Add type hints and fix middleware args
- 👔 Adapt cache header strategy

## [v2026.2.9-c6e59e4] — 2026-2-9

- ✨ Switch to laravel sanctum based auth. Drop support for the JWT approach

## [v2026.2.9-6cafbeb] — 2026-2-9

- 🚑 Fix login issues
- ✨ Switch to laravel sanctum based auth. Drop support for the JWT approach
- 👔 Add type hints and fix middleware args
- 👔 Adapt cache header strategy
- ⬆️ Bump versions
- 👔 Expose rv in SpaceResource

## [v2026.2.5-e533eba] — 2026-2-5

- 🐛 Register teams/hierarchy before teams resource

## [v2026.2.5-5423468] — 2026-2-5

- 👔 Improve payloads
- 🚑 Revert to open CORS to handle user websites

## [v2026.2.4-fd13478] — 2026-2-4

- 🗃️ Move 2FA fields to initial users migration
- ⬆️ Bump versions
- 🔒 Restrict CORS origins and add mgmt path
- 🗃️ Prepare database notifications
- ✨ Implement block version and templates
- 🐛 Fix Dumper arguments (again2)
- 🐛 Fix Dumper arguments (again)
- 🐛 Fix Dumper arguments

## [v2026.2.3-4349b33] — 2026-2-3

- ✨ Implement block version and templates

## [v2026.2.3-588bd60] — 2026-2-3

- 🐛 Fix Dumper arguments (again2)
- 🐛 Fix Dumper arguments (again)

## [v2026.2.3-65a6da4] — 2026-2-3

- 🐛 Fix Dumper arguments
- 👔 Tailor backup to Docker container

## [v2026.2.2-8e8adc9] — 2026-2-2

- ✨ Add backup solution for db and storage
- 🚑 Allow non-2fa to login again
- 🚑 Fix verified middleware for mgmt routes

## [v2026.2.1-7fdb4ba] — 2026-2-1

- 🚑 Allow non-2fa to login again

## [v2026.2.1-0c38ee8] — 2026-2-1

- 🚑 Fix verified middleware for mgmt routes
- ✨ Implement user security features (2FA)
- ✨ Implement Team Members management
- 🐛 Fix zed commit errors

## [v2026.1.31-ff9b1fb] — 2026-1-31

- 👔 Add custom mail templates and assets
- ⬆️ Bump Composer dependencies
- 🩹 remove soft-deleted invites in unique check

## [v2026.1.31-a5904af] — 2026-1-31

- 🐛 Fix zed commit errors
- 👔 Add custom mail templates and assets
- ⬆️ Bump Composer dependencies

## [v2026.1.31-65acf82] — 2026-1-31

- 🩹 remove soft-deleted invites in unique check
- 🐛 Fix code review issues
- 🐛 Ignore soft-deleted rows in validation rules
- 👔 Emit ContentUpdated event on save and ContentDeleted on soft delete
- ✨ Implement user presence handling
- 🩹 Fix comment reaction authorization
- 👔 Improce comment policies and validation
- ✨ Implement commenting system with replies, reactions and resolution
- 👔 Switch to queued publishing workflow

## [v2026.1.29-a4cda16] — 2026-1-29

- ⬆️ Bump dependencies in composer.lock
- 🐛 Fix apparent issues in invite handling and validation
- 🐛 Guard team attach when team is null
- 🐛 Scope invite email uniqueness to provided target
- 🐛 Set role to owner for personal team
- ⚰️ Remove redundant null check in invite show
- ♻️ Refactor invite controllers and filter
- ♻️ Improve invite flow and user registration
- 🐛 Fix expected response for register
- 👔 adapt invite registration and split name fields
- ✨ Improve and finalize invite process
- 🐛 Fix authorize argument order in ReleaseController
- 🐛 Only publish releases with committed_at null
- ♻️ Move search indexing out of DB transaction
- ✨ Add release management features

## [v2026.1.26-376d2a4] — 2026-1-26

- 👔 Make content publishing atomic and robust
- ⚰️ Remove unused commented-out code
- 🩹 handle missing owner gracefully
- ✨ Add content scheduling process
- ⚡️ Boost space connection cache handling
- 🩹 Improve buggy SpaceSettings handling
- 👔 Adapt content asset handling for i18n

## [v2026.1.25-0746b51] — 2026-1-25

- ✨ Add a YAML-based import/export for assets data
- ✨ Add asset data import/export support
- ➕ Add maatwebsite/excel package
- 🎨 Improve code style

## [v2026.1.24-919401f] — 2026-1-24

- ✨ add language constraints to search
- 👔 Improve settings handling
- 🩹 Improve i18n overlay handling
- 👔 Enable locale-aware slugs generation
- ♻️ Cast settings to SpaceSettings
- 🩹 Prefer request space over app currentSpace
- ♻️ Use app('currentSpace') instead of route param

## [v2026.1.23-d316150] — 2026-1-23

- ⬆️ Bump composer dependencies
- 🧑🏻‍💻 Add Zed debug task for Xdebug
- ✨ Add search service and drivers

## [v2026.1.15-d663eb6] — 2026-1-15

- ⬆️ bump Composer dependencies
- 🩹 generalize header usage
- 👔 improve x-enforce-external-id validation for assets

## [v2026.1.11-c0d436b] — 2026-1-11

- 👔 improve x-enforce-external-id validation
- 🔧 adapt rate limiting again
- ✨ implement external_id validation when x-enforce-external-id is present
- 🩹 handle external_id for assets

## [v2026.1.11-4589236] — 2026-1-11

- 🩹 generalize header usage
- 👔 improve x-enforce-external-id validation for assets
- 👔 improve x-enforce-external-id validation
- 🔧 adapt rate limiting again
- ✨ implement external_id validation when x-enforce-external-id is present

## [v2026.1.11-39218b4] — 2026-1-11

- 👔 improve x-enforce-external-id validation for assets
- 👔 improve x-enforce-external-id validation
- 🔧 adapt rate limiting again
- ✨ implement external_id validation when x-enforce-external-id is present
- 🩹 handle external_id for assets
- 👔 improve rate limiting
- 👔 improve external_id handling
- ⬆️ upgrade nikic/php-parser to version 5.7

## [v2026.1.11-35f0717] — 2026-1-11

- 🔧 adapt rate limiting again
- ✨ implement external_id validation when x-enforce-external-id is present
- 🩹 handle external_id for assets
- 👔 improve rate limiting
- 👔 improve external_id handling
- ⬆️ upgrade nikic/php-parser to version 5.7
- ✨ handle external_id for content migration scenarios
- 🔧 disable rate limiting
- ✨ implement custom OpenApi based docs generation
- 🔥 remove dedoc/scramble implementation

## [v2026.1.11-6ba1014] — 2026-1-11

- 🔧 disable rate limiting
- 🩹 update validation rules for block and i18n_parent_id fields
- 🐳 fix docker copy

## [v2026.1.10-4d3551a] — 2026-1-10

- 🐳 fix docker copy
- 🩹 fix user database connection
- 👔 implement fixed validation rules
- 🩹 use currently configured driver as default when creating a new storage
- 👨🏼‍💻 render errors in non production envs
- 👔 expose content_updated_at in SpaceResource
- 👔 expose icon and color in content stats
- ⬆️ bump dependencies

## [v2025.12.11-098ab44] — 2025-12-11

- ⬆️ upgrade packages

## [v2025.11.8-3e2d252] — 2025-11-8

- ⬆️ upgrade packages
- 🔧 update php.ini configuration for performance and security

## [v2025.11.6-8bc1f5d] — 2025-11-6

- 🐳 improve dockerfile for structure and efficiency
- ⬆️ upgrade aws-sdk-php to version 3.359.6

## [v2025.11.5-453721f] — 2025-11-5

- 🐳 improve copy order for caching
- 👷‍ use jq to handle json payload for discord notification
- 👷‍♂️ remove sensitive details from discord notifications
- 🧑🏻‍💻 link project in discord notification
- ✅ fix failing tests
- 🔒 purify user fillable attributes
- 🔒 fix team policy roles
- ✏️ fix the logging index names
- 👷‍ improve discord webhook
- ⬆️ upgrade packages

## [v2025.11.5-1adb008] — 2025-11-5

- ✅ fix failing tests
- 🔒 purify user fillable attributes
- 🔒 fix team policy roles
- ✏️ fix the logging index names
- 👷‍ improve discord webhook
- ⬆️ upgrade packages
- 🧑🏻‍💻 post deployments to discord channel

## [v2025.11.4-0311895] — 2025-11-4

- 👔 add more statistics to space stats
- 👔 use hourly space stats for dashboard
- 💡 update doc blocks
- 👔 prevent tracking usage as default
- ✏️ use main- as image prefix

## [v2025.11.3-184c88c] — 2025-11-3

- 🐳 add composer.json to Dockerfile

## [v2025.11.3-056a962] — 2025-11-3

- 👔 use hourly space stats for dashboard
- 💡 update doc blocks
- 👔 prevent tracking usage as default
- ✏️ use main- as image prefix
- 🐳 add composer.json to Dockerfile
- ⬆️ upgrade packages
- 👔 run scheduler
- 🐳 include zlib extension
- ✨ implement cloudfront log parsing
- 🚚 rename ai_tables to follow convention
- ⬆️ upgrade packages

## [v2025.9.2-0457449] — 2025-9-2

- ✨ add redirect retrieval and usage functionality

## [v2025.8.26-67840c9] — 2025-8-26

- 👔 finish icon upload for space
- 🩹 update token execution queries to use 'started_at' instead of 'created_at'
- ⚡️ improve token execution handling

## [v2025.8.20-a555c74] — 2025-8-20

- 🩹 update token execution queries to use 'started_at' instead of 'created_at'

## [v2025.8.20-22fd6a9] — 2025-8-20

- ⚡️ improve token execution handling
- ✨ introduce AI model selection and usage tracking
- ✨ add meta tags AI generation feature
- 🩹 update content filter to use qualified column names

## [v2025.8.9-bfe9e4c] — 2025-8-9

- 🩹 update content filter to use qualified column names
- 👔 allow to filter content by parent_id

## [v2025.8.8-8729143] — 2025-8-8

- 🎨 use array for select statements
- 👔 force published as vid default in content request

## [v2025.8.8-51ece3e] — 2025-8-8

- 👔 get rid of version param and only use vid
- 👔 rename cache buster from ts to rv

## [v2025.8.7-23ff98c] — 2025-8-7

- 👔 expose thumbnails and duration in asset metadata
- 👔 allow floats regex pattern for gravity validation
- 🔒 enforce secure redirect for production environment
- 🔒 enforce secure redirect
- 👔 introduce ts in content responses

## [v2025.8.4-7ea906e] — 2025-8-4

- 🔒 enforce secure redirect for production environment

## [v2025.8.4-5b5d689] — 2025-8-4

- 🔒 enforce secure redirect
- 👔 introduce ts in content responses
- 🩹️ improve local storage processing logic
- ⬆️ upgrade dependencies in composer.lock
- 🔒 enforce secure redirect for production environment

## [v2025.7.30-9bbbb7a] — 2025-7-30

- 🔒 enforce secure redirect for production environment
- 👔️ simplify query parameter from b10cks_ts to ts

## [v2025.7.29-9011bf5] — 2025-7-29

- 👔 redirect if b10cks_ts is missing
- 🗃️ touch content_updated_at on updates
- 🗃️ add content_updated_at timestamp to Space model

## [v2025.7.28-c6d15dc] — 2025-7-28

- 👔 update pagination limit for block retrieval

## [v2025.7.28-7cce92d] — 2025-7-28

- 👔 handle non-image based assets

## [v2025.7.27-468a4f5] — 2025-7-27

- 🚧 temporary deactivate unique validation rules
- 🔧 update block request type validation to include 'universal'
- ⚡️ add Cache headers to data API
- 👷 tighten version tag pattern in deployment configuration

## [v2025.7.26-1071d9a] — 2025-7-26

- ⚡️ add Cache headers to data API
- 👷 tighten version tag pattern in deployment configuration
- 🔧 update php security and performance settings
- 🧱 add queue worker and reduce octane workers

## [v2025.7.26-45cc8f0] — 2025-7-26

- 👷 enhance Docker build process with caching support
- 🩹 handle null header in AcceptHeader locale parsing
- 🩹 configure trusted proxies and force HTTPS in production environment
- 👷 disable wait-for-service-stability in deployment workflow

## [v2025.7.25-ded640a] — 2025-7-25

- 🩹 adapt storage configuration resolution and factory

## [v2025.7.25-743e52d] — 2025-7-25

- 🩹 configure trusted proxies and force HTTPS in production environment
- 👷 disable wait-for-service-stability in deployment workflow
- 🩹 adapt storage configuration resolution and factory
- 🩹 fix asset URL generation to use ilum URL
- 👷 simplify tag creation in release script with short hash

## [v2025.07.25.2] — 2025-07-25

- 🩹 fix version extraction in deployment workflow

## [v2025.07.25-1] — 2025-07-25

- 🩹 add conditional initialization for PostHog API key

## [v2025.07.25] — 2025-07-25

- 🧱 add deployment workflow for AWS ECS
- 🩹 remove Slug cast from Block model
- 🚧 temporary disable database validations
- 👔 add 'url' to asset data in AssetHandler
- 🩹 ensure an object is returned
- 🔧 change 'type' to 'block' in ContentResource
- 🎉 I’m one with the Force. The Force is with me.
