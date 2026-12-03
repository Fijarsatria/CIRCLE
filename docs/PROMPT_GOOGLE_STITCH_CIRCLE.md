# Paket Prompt Google Stitch untuk CIRCLE

Versi 1.0 · 5 November 2026

Gunakan bersama PRD CIRCLE. Prompt ini menghasilkan rancangan UI dan prototipe; autentikasi, database, pemeriksaan izin, pemrosesan foto dan perilaku server tetap harus diimplementasikan di Laravel.

## Cara memakai

1. Buat proyek desain baru di [Google Stitch](https://stitch.withgoogle.com/). Mulai dengan pengalaman mobile untuk user dan guest.
2. Tempel MASTER PROMPT di bawah terlebih dahulu. Jika tersedia masukan gambar, tambahkan logo CIRCLE atau tangkapan layar program awal sebagai referensi visual. Jangan unggah kata sandi, NIM, atau data lokasi asli.
3. Kirim PROMPT 1 sampai PROMPT 5 secara berurutan. Periksa setiap kelompok sebelum melanjutkan. Jangan mengubah identitas visual di tengah pengerjaan.
4. Untuk admin, lanjutkan pada kanvas/proyek yang sama jika pengaturan perangkat mendukung, atau gunakan proyek desktop terpisah dengan MASTER PROMPT dan token yang sama. Kirim PROMPT 6.
5. Kirim PROMPT 7 untuk state penting, lalu PROMPT 8 untuk menyambungkan interaksi dan melakukan pemeriksaan konsistensi. Jika hasil terlalu banyak atau terpotong, pecah satu kelompok menjadi dua; pertahankan ID layar.
6. Gunakan PROMPT REVISI untuk perubahan yang terarah. Setelah disetujui, minta spesifikasi komponen dan ekspor tampilan yang tersedia. Jangan menganggap hasil visual sebagai backend yang sudah berjalan.

Nama mode atau menu Stitch dapat berubah. Instruksi ini berfokus pada hasil desain yang diperlukan, bukan nama tombol tertentu. Pendekatan prompt, referensi visual dan iterasi didukung oleh [pengantar resmi Stitch](https://developers.googleblog.com/stitch-a-new-way-to-design-uis/) dan [pembaruan Google Labs](https://blog.google/innovation-and-ai/models-and-research/google-labs/stitch-updates/).

---

## MASTER PROMPT

Copy everything between BEGIN and END into Stitch.

BEGIN MASTER PROMPT

Design CIRCLE, a thoughtful, polished, map-centered social web application for small trusted groups of Indonesian students, close friends, couples, families and communities. It connects places, photo moments, private circles and conversations. This is an application people actually use, not a promotional landing page and not a generic enterprise dashboard.

Deliver a coherent, high-fidelity UI system and connected prototype with realistic Indonesian content. The main user and guest experience must be mobile first at 390 × 844 CSS pixels, usable at 360 and 375 pixels and expandable to tablet and desktop. The administrator experience is desktop first at 1440 × 1000, usable at 1280. Responsive mobile admin remains readable but does not dictate its main workflow. These are browser screens, not a native OS app; do not add fake system status bars inside the web content.

PRODUCT PURPOSE

Help someone answer three simple questions: “Bagaimana kabar orang terdekatku?”, “Momen ini ada di mana?”, and “Kapan kita bisa bertemu?”. A user can see an intentionally shared location, open a photo moment tied to a fixed posting location, and continue the conversation with an approved friend. Photo moments may have no location. A user can use social features even when location permission is denied.

EXACTLY THREE SYSTEM LEVELS

1. Guest: signed out. Can explore profiles and moments explicitly public from public profiles. Cannot view live device locations, private circles, private photos, conversations, member lists or stored places. Social actions lead to a clear login/register gate with a way to return.
2. User: signed in and active. Can manage a profile, request and approve friendships, create/join circles by invitation, post photo moments, choose an audience, share location to an accepted circle for a fixed duration, chat privately with accepted friends, save and intentionally share meeting points, block users and report visible moments.
3. Admin: manages system reports and account restrictions through a dedicated desktop workspace. Can see counts and the specific reported context required for moderation. Does not automatically gain access to precise device locations, private photos or all private conversations. Never design a map tracking all users or an inbox of everyone's messages.

Circle owner and circle member are permissions of a normal User within one circle. They are not extra system roles. An owner may invite, manage circle information, remove members and transfer ownership. An owner cannot turn on another person's location sharing. Admin status does not automatically make someone a circle owner.

PRIVACY RULES THAT MUST APPEAR IN THE DESIGN

- Browsing a map never enables location sharing. Joining a circle never enables sharing. Creating an account never requests geolocation.
- A private profile is the default for a new account. Profile visibility is separate from each moment's audience and from a device-location session.
- Moment audiences are “Teman”, “Circle”, “Hanya saya”, and “Publik” only when the account is public. “Teman” means an approved mutual relationship. Circle audience requires one accepted circle.
- The default moment audience is “Teman”. Always show the current audience with an icon and text. A public profile is not consent to broadcast precise device location.
- Precise device sharing is limited to a user-selected accepted circle for 15 minutes, 1 hour or 8 hours. A consent sheet must show who will see it, duration, precision, foreground limitation and a prominent stop control.
- Request browser location permission only after the user chooses a circle and duration and confirms “Izinkan dan mulai berbagi”. Do not request real device permissions inside a static prototype.
- “Jeda berbagi” is always easy to find while a session exists. Show remaining time and last update. A session may be active while its coordinate is unavailable; do not combine those meanings.
- Updates are only promised while the page is active and visible. Do not imply that a web prototype tracks a closed browser or guarantees background tracking.
- Locations older than 2 minutes or less accurate than 100 meters have no precise marker. Show “Lokasi tidak tersedia” and a safe last-updated label. Do not invent movement or online status.
- Pausing, expiry, leaving/removal from a circle, blocking or suspension revokes relevant access. React in the UI by removing unavailable markers and private content. Rejoining does not reactivate a previous session.
- Photo moment coordinates are fixed check-in coordinates from posting time. A moment thumbnail does not travel with a person's live avatar.
- A guest sees only intentionally posted public check-ins, never device-location avatars. Blocked public content may still be accessible through a separate signed-out session; do not promise absolute invisibility.
- Private photo links and shared moment links do not bypass the audience. An unauthorized recipient sees “Konten tidak tersedia”.
- A stored meeting point is private by default. Sharing that one place does not turn on location tracking.

VISUAL DIRECTION

Keep CIRCLE's circular identity. Use a simple circle logo containing three connected dots, paired with the lowercase wordmark “circle.”. Maintain a recognizable, intentional visual language throughout the application.

The tone is warm, calm, contemporary, friendly and trustworthy. Make it feel like a small place for meaningful daily connections. Use generous but purposeful space, clean surfaces, soft lavender accents, strong hierarchy and beautiful photo moments. Avoid a generic startup hero, oversized gradients, neon decoration, excessive glass effects, childish stickers, dense mobile dashboards or a grid of meaningless metrics.

Use these tokens consistently:

- Primary #6552D9; primary hover #4F3DBC; lavender surface #F0EDFC.
- Canvas #FAF9F7; card #FFFFFF; border #E9E7EE.
- Main text #252437; secondary text #6C6C7E on light surfaces.
- Success #2C7058; destructive #AF3044; always pair state color with readable text and an icon.
- Typography: Inter if available; otherwise a readable system sans serif. Headings are clear and slightly expressive. Mobile primary body text and form inputs target 16 px; supporting labels may be smaller but remain readable. Do not use decorative serif type for controls.
- Mobile gutters 16–20 px; spacing scale 4, 8, 12, 16, 24, 32. Main cards radius 18–22 px. Inputs and buttons radius 10–12 px.
- Use one consistent outline icon family, such as Lucide, with consistent stroke weight. Do not use emoji as structural icons.
- Touch targets at least 44 × 44 px. Preserve safe areas and reserve bottom space for navigation and the mobile keyboard.
- Subtle transitions, approximately 150–250 ms, using opacity and transform. Honor reduced motion. No constant pulsing that falsely implies live data.

MAP AND CONTENT LANGUAGE

The map is central. Use a plausible, quiet map of the Bandung/Telkom University area with visible map-provider attribution, gentle roads and green space. Treat all sample coordinates and people as illustrative demo data. Use a rounded-square photo thumbnail for a moment and a circular avatar for an authorized device location. Provide a text/list alternative. Do not use an unlabeled decorative map image as the entire functional design.

Use first names Fijar, Azizah, Roby and Abdul in sample content. Example circle “Circle dekat” with four members, another “Kelompok 8 WebPro”. Example moments: “Ngopi sebentar, cerita lebih lama.” at “Kedai Senja”; “Jeda kecil di antara kelas.” at “Taman kampus”; “Langit sore selalu punya cerita.” at “Bandung”. Realistic time labels must match the displayed state. These are sample personas and content, not research findings.

Use Indonesian for all visible text, labels, errors, buttons and empty states. Keep it direct and human. Examples: “Bagikan lokasi”, “Jeda berbagi”, “Buat momen”, “Terima undangan”, “Hanya saya”, “Simpan perubahan”, “Coba lagi”, “Belum ada momen di sini.”. Avoid technical terms such as API, database, middleware, polling, token or server in ordinary product flows.

NAVIGATION

Mobile user navigation has exactly five persistent labeled items: Peta, Momen, Circle, Chat, Profil. Additional destinations—Temukan teman, Tempat tersimpan, Privasi, Laporan and later Notifikasi—are reached through relevant pages. Keep active-tab state obvious. Mobile chat uses a conversation list then a detail screen with a clear back action. Desktop may use a sidebar and a two-pane chat layout.

Admin navigation: Ringkasan, Laporan konten, Pengguna, Log tindakan. Include “Kembali ke aplikasi” and logout. Use a restrained desktop workspace with clear tables, search, statuses and a decision drawer, not a stretched mobile screen.

COMPONENTS AND QUALITY

Create reusable components for primary/secondary/destructive buttons, icon buttons, input and inline error, select, audience pill, circle card, member row, moment card, avatar marker, photo marker, toast, bottom sheet, modal, confirmation, empty state, loading state and admin table row.

Every action needs a plausible next state. Use disabled and busy states during submission. Provide accessible labels and visible keyboard focus. Dialogs trap focus, close via Escape and return focus to the trigger. Do not rely on color, hover, dragging or icons alone. Keep contrast aligned with WCAG 2.2 AA and support text zoom. Do not show success until the simulated request is acknowledged.

Show loading, empty, validation error, connection failure, unauthorized, session expired, deleted content, location denied, low accuracy, stale location, paused sharing and expired sharing states. A short toast confirms completion; longer errors remain next to the relevant control. A destructive or consequential action states the affected person/content and requires confirmation.

BUILD BOUNDARY

This design will be implemented in Laravel 12 + Blade + Bootstrap 5.3 + TypeScript + PostgreSQL + Leaflet. When export is available, prefer semantic HTML/CSS and components that can be translated into Blade. Do not invent backend integrations, database connectivity, working authentication, real location permission or security guarantees in the prototype. Do not replace the required Laravel backend with another service.

Do not design P1 features as if they are available in the main navigation: likes/comments, trip planning, automatic activity estimation and push notifications belong to a later stage. Do not add payments, ads, SOS, video calls, background tracking promises, a native home-screen widget or AI suggestions.

Wait for each requested screen batch. Maintain the same tokens, screen IDs, components and product rules in every batch. Make the work refined enough to serve as the visual specification for a university final project.

END MASTER PROMPT

---

## PROMPT 1 Guest dan autentikasi

BEGIN PROMPT 1

Using the established CIRCLE master specification, create these four connected mobile web screens at 390 × 844. Preserve the design system and all privacy rules.

G01 — Jelajahi publik. Header has the logo, Masuk and Daftar. Title “Cerita di sekitarmu.” with concise supporting text. The map has public photo check-ins, a clear Bandung region label, map attribution, recenter control and a Momen filter. There are no live device-location avatars. A comfortable lower card explains “Lokasimu belum dibagikan” and invites “Buat circle-mu”. Below the map are public moment cards with author, relative time, audience, image, caption and optional fixed place. Let the user browse without geolocation. The guest can return from a login gate without losing context.

G02 — Detail momen publik. Show a large photo, author, publication time, “Publik”, caption and optional place. A place action opens the public map at this posting point. A social action explains “Masuk untuk terhubung” with Masuk, Buat akun and Kembali. Do not reveal a private circle, member list, email, precise live location or private chat.

G03 — Masuk. A focused, warm screen with CIRCLE identity, Email, Kata sandi, a password visibility control, a primary “Masuk ke CIRCLE” action, link to Daftar and “Jelajahi sebagai guest”. Labels remain visible. Allow paste and password managers. Provide a variant with a general sign-in error, a loading button, and a rate-limit message. Avoid social-login or recovery buttons that imply configured integrations.

G04 — Daftar. Fields Nama, Email, Kata sandi and Ulangi kata sandi. Explain “Lokasimu tetap privat sejak awal.”. Show password guidance and inline validation. The primary action is “Buat akun”. Include login and back-to-guest links. After success, enter M01 with sharing off and optional onboarding hints. No map permission request occurs during sign-up. An account is always User; there is no role picker.

Connect G01 → G02, G01/G02 → G03/G04, G03/G04 → M01 placeholder, and back-to-guest links. Provide readable empty and network-error variants for public moments. Use realistic Indonesian text, not lorem ipsum. Do not generate the admin workspace in this batch.

END PROMPT 1

## PROMPT 2 Peta dan persetujuan lokasi

BEGIN PROMPT 2

Continue the same CIRCLE project. Create M01 and M11 with state variants; do not redesign G01–G04.

M01 — Peta user. This is the primary signed-in home screen. Top identity and create-moment action, title “Dekat, meski sibuk.”, a dominant map, filters “Momen” and “Lokasi circle”, recenter action, visible attribution and a concise legend. Use square photo markers for fixed posting points. Show circular person markers only in the authorized location layer. A persistent sharing card has separate session status, coordinate freshness and action. Default: “Lokasimu belum dibagikan” and “Bagikan lokasi”. Below are recent moments or a compact member list; keep the map usable rather than burying it under cards. Bottom navigation: Peta, Momen, Circle, Chat, Profil.

M01 detail sheet — Tapping a moment opens photo preview, author, posting time, audience, place and “Lihat momen”. Tapping an authorized person opens name, last update, accuracy context and “Kirim pesan” only if friendship permits. Distinguish fixed check-in from device location in both text and shape. Provide the same information through a compact accessible list.

M11 — Consent bottom sheet. Title “Bagikan dengan sadar.”. Brief explanation: precise location is visible only to accepted members of the chosen circle. Required circle selector; duration choices 15 menit, 1 jam, 8 jam. Summary explicitly states chosen recipients, precision, expiry and “Pembaruan hanya saat halaman aktif dan terlihat.”. Primary “Izinkan dan mulai berbagi”, secondary Batal. This action leads to a simulated browser-permission result, not a real permission prompt.

State variants:

- Waiting for permission: clear loading, cancel remains possible, no success yet.
- Permission denied: “Izin lokasi belum diberikan.” with explanation that moments and chat still work, Buka panduan izin and Kembali. Do not force the user to grant it.
- Active and accurate: “Berbagi ke Circle dekat · berakhir 10.30”, remaining duration, last update, and prominent “Jeda berbagi”. Never label everyone always online.
- Active but unavailable: “Sesi aktif · lokasi belum tersedia” with reason such as low accuracy or stale data. Remove the precise pin. Do not confuse active permission with a fresh coordinate.
- Paused: pin removed, confirmation “Berbagi lokasi dijeda.”, primary “Bagikan lagi” which reopens consent.
- Expired: “Waktu berbagi selesai.”, no precise pin, new consent needed.
- Network or map-tile failure: keep list alternatives and truthful last-update labels; provide Coba lagi.
- No accepted circle: consent sheet explains that a circle is needed and links to M04, without requesting permission.

Connect map markers, consent, cancellation, active → pause, expired → consent and create moment → M03 placeholder. Prioritize one-handed mobile use and safe areas. At desktop, adapt M01 into map plus side member panel rather than simply stretching all cards.

END PROMPT 2

## PROMPT 3 Momen dan unggahan foto

BEGIN PROMPT 3

Continue with the same system. Create M02, M03 and M13 as connected mobile screens and sheets.

M02 — Momen feed. Title “Setiap momen berarti.”. Strong photo cards with author, relative time, explicit audience, caption and optional posting place. Add a clear Buat momen action. Only show content the current viewer is permitted to see. The overflow menu supports reporting and owner-only edit/delete actions. Do not show functioning likes/comments because those are P1. Include a meaningful first-use empty state and a loading skeleton that reserves photo space.

M03 — Buat momen, a short sequence with an unambiguous finish:

1. Choose a photo from device/camera entry supported by the browser; show “JPG, PNG, WebP · maksimal 5 MB”. Allow replacing or removing the selection.
2. Show preview, caption up to 500 characters with count, and audience selector. Default “Teman”. Options “Circle” with required circle selector, “Hanya saya”, and “Publik” only for public profiles.
3. Optional “Tambahkan lokasi posting” opens manual place or map-point selection. Explain this is the fixed place attached to the moment, not live tracking. The moment remains valid without location. Do not silently read EXIF GPS or enable location sharing.
4. Review photo, caption, audience and optional place before “Bagikan momen”. Show upload progress/busy state and prevent duplicate taps. Only then show confirmation and insert the moment in M02.

Create variants for photo too large, unsupported file, corrupt upload, missing caption, missing circle, network failure, retry and success. Preserve valid draft fields when errors occur. For a private profile, show a helpful alternative instead of a misleading public option.

M13 — Laporkan momen. Show the specific selected moment context without exposing unrelated private data, reason field 5–200 characters, Cancel, and “Kirim laporan”. On success say “Laporan diterima.”, not “Konten dihapus”. Reporting does not automatically decide guilt or delete the post. Guest reporting requests login.

Also provide owner delete confirmation that names the moment and explains it will disappear from the feed and map. Changing audience rechecks who can see it. A deleted, hidden or unauthorized linked moment shows “Konten tidak tersedia” with a back action and no leaked preview.

Connect M01 moment markers → G02-style detail adapted to the authorized user, M02 → M03, M03 success → M02, M02 menu → M13, and authorized detail → M07 without automatically sending a message.

END PROMPT 3

## PROMPT 4 Circle teman dan undangan

BEGIN PROMPT 4

Create M04, M05 and M10 using the existing CIRCLE components and typography.

M04 — Circle list. Separate joined circles from pending invitations. Cards show circle name, short description, member count, owner context and a meaningful state. Have one primary “Buat circle”. First-use empty state: “Mulai dari lingkaran kecil.” and a button to create the first circle. Create-circle sheet has name up to 60 and description up to 160 characters; no location permission request.

M05 — Circle detail and invitation. Show name, description, owner, accepted members and pending members with explicit labels. Owner actions: Undang teman, Edit circle, Kelola anggota and transfer ownership. A normal member sees their own Keluar action. Do not show controls to activate another member's location.

Invitation variant: show sender/owner, circle identity, intent and the statement “Bergabung tidak membagikan lokasi.”. Actions Terima undangan and Tolak. Accepted state grants content access only; location sharing remains a separate optional action. Revoked or expired invitation has a clear unavailable state. Pending users cannot browse private circle moments or member locations.

Owner management variants: invite by known email or user search, pending state, remove-member confirmation, transfer to an accepted member, edit information, delete-circle confirmation. Leaving/removing/deleting explicitly revokes related access and sharing. An owner cannot leave without transfer or deletion. The UI must explain this constraint. Do not turn private circle moments public when a circle is deleted.

M10 — Temukan teman. Search users by name, display only permitted basic profile data, request friendship, review incoming requests, accept/reject and show accepted status. A friendship is mutual after approval. Prevent self-requests, duplicates and blocked-user actions. Provide remove-friend confirmation, block confirmation and a route to the blocked list. “Diblokir” is not equivalent to merely unfollowed.

States: no search results, request sent, request already pending, invite rejected, invite expired, accepted member, removed member, left circle, blocked person, empty member list, loading and network failure. Preserve the same privacy explanations across screens.

Connect M04 → create circle → M05; invitation → accepted M05; M05 → M11 optional sharing; M10 accepted friendship → M06/M07; remove/leave returns to the appropriate list and removes access. Show one mobile flow at a time instead of overwhelming one screen with every management control.

END PROMPT 4

## PROMPT 5 Chat profil privasi dan tempat

BEGIN PROMPT 5

Continue the existing CIRCLE UI. Create M06, M07, M08, M09, M12 and M14.

M06 — Conversation list. Only approved, active, unblocked friends can be conversation partners. Rows show person, a truthful latest-message preview and timestamp. No fake online/typing/read status. Empty state leads to Temukan teman. On mobile, selecting a row opens M07; on desktop the same pattern becomes two columns.

M07 — Conversation detail. Back action, recipient identity, message history, time, draft field and Send. Distinguish outgoing and incoming messages with alignment plus color. Use examples “Sudah di kedai. Mau titip minum?” and a reply. Sending has Mengirim, Terkirim after acknowledgement, and Gagal with Coba lagi. Preserve failed drafts, avoid duplicate messages on retries, keep the composer above the mobile keyboard. Shared moment/place cards show only content the receiver is authorized to see. A blocked or no-longer-friend state disables sending with a clear reason. Do not add voice notes, media attachments or video calling.

M08 — Own profile. Avatar, name, short bio, private/public badge, Edit profil, Teman, Tempat tersimpan, Privasi and logout. Email appears only here for the owner. Profile editor includes name, bio, photo and visibility with a clear description. New accounts default private. Changing public to private explains the effect on older public moments. It never changes device-location sharing automatically.

M12 — Privacy controls. Clearly separate profile visibility, per-moment audience guidance, active location sessions with audience/expiry/stop, and blocked users with explicit unblock confirmation. A large “Jeda semua berbagi lokasi” control is easy to find. Show no active session as a normal state. Unblocking does not automatically restore a friendship or location session. Logout confirmation explains that it ends the session and location updates; no deceptive retention flow.

M09 — Saved places. Private list of places with name, note and optional thumbnail map. Empty state encourages saving a first place. Add place via a map point or valid manual coordinates, name up to 80 and note up to 160. Keep the form understandable for nontechnical users and use map selection as the preferred design.

M14 — Place detail. Name, note, explicit fixed meeting point, Buka peta, Bagikan and Hapus. Share options: send to a permitted friend, copy a link or use the device share sheet. Say “Membagikan tempat tidak membagikan lokasi perangkatmu.”. Opening Google Maps is an external navigation action. Delete confirmation names the saved place.

Connect bottom navigation and back actions consistently. Show keyboard, long text, no friends, failed message, unavailable shared moment, no saved places, blocked list and location-paused variants. Do not add unrelated social features. Keep technical implementation words out of product copy.

END PROMPT 5

## PROMPT 6 Panel admin desktop

BEGIN PROMPT 6

Use the same CIRCLE identity and semantic tokens, but create a dedicated administrator workspace at 1440 × 1000, also usable at 1280. This is a desktop workflow with a left sidebar and dense but readable tables, not a magnified mobile user screen.

Sidebar: logo, ADMIN WORKSPACE, Ringkasan, Laporan konten with open-count badge, Pengguna, Log tindakan, Kembali ke aplikasi and Keluar. Top bar: breadcrumb and admin identity. Navigation and tables must support keyboard use. Use explicit statuses, readable labels and restrained hierarchy.

A01 — Ringkasan. Heading “Jaga circle tetap nyaman.”. Four useful metrics only: Pengguna terdaftar, Circle dibuat, Momen terbit, Laporan terbuka. Do not invent growth percentages, revenue, usage charts or monitoring maps. Show an honest moderation queue preview and privacy reminder that precise locations and private conversations are not generally accessible to administrators.

A02 — Report queue. Table with report ID, reported object, reason/category, reporter's minimum permitted identity, date, state and Tinjau. Include filters status/date, search and pagination. States Terbuka, Sedang ditinjau and Selesai. Empty state “Belum ada laporan.”. Content that is unavailable is identified without leaking unrelated data.

A05 — Report detail / decision drawer. Show the single reported moment context, reason, history and limited permitted evidence. In the initial program, private-photo viewing is not available; use a clear textual context rather than inventing full private access. Decision choices “Tutup laporan tanpa tindakan” and “Sembunyikan momen”. Require a reason of 5–500 characters. Preview the exact affected object. Save has a busy state; success updates queue and log. A second admin trying to resolve an already completed report sees a conflict state, not a duplicate success. Reporting alone does not automatically establish a violation.

A03 — User management. Table with basic identity, system role, status, created date and explicit actions. Filters and name search. Allow Batasi akun and Aktifkan kembali for ordinary users. Do not show a universal role editor or permanently delete accounts. Protect admin accounts from the generic restriction action. No user email dump, location column, private photo gallery or all-user message viewer.

A06 — Restrict/activate confirmation. Identify the target, current state, intended action and required reason. Restriction explains that the account loses access and active location sessions are revoked. Reactivation explains that previous location sharing does not resume. Confirm and Cancel must be visually distinct; no destructive action from a one-click table icon.

A04 — Audit log. Read-only timeline or table with actor, action, target, reason and timestamp. Filters are useful but do not let admins edit or erase entries in this workflow. Avoid coordinates and message bodies in the log. Clicking a target opens its allowed context, not unrestricted private data.

Provide responsive tablet/mobile admin variants where tables scroll within a labeled region without horizontal page overflow. Connect A01 → A02 → A05 → resolved queue/audit; A03 → A06 → updated user/audit; all sidebar entries and back-to-app. Maintain the main application's identity without copying its bottom navigation into desktop admin.

END PROMPT 6

## PROMPT 7 Lengkapi semua keadaan penting

BEGIN PROMPT 7

Audit the existing CIRCLE screens against these state and accessibility requirements. Preserve the approved layout, colors and components. Create only missing state variants, labeled with the original screen ID and a descriptive suffix.

1. Loading and busy: reserve photo/map space, disable double submission, keep cancellation where appropriate, do not claim completion prematurely.
2. First use: no moments, circles, friends, chats, places or reports. Each explains the state and offers one relevant next action.
3. Form errors: empty fields, duplicate email, invalid sign-in, missing circle audience, unsupported/oversized photo, invalid coordinates and missing moderation reason. Associate messages with fields and provide a focusable error summary for several failures.
4. Privacy: anonymous gate, unauthorized content, expired session, removed circle membership, blocked friend, deleted/hidden moment and unauthorized media link. Do not reveal private previews in error states.
5. Location: permission denied, unavailable/timeout, waiting for first coordinate, low accuracy, stale coordinate, active valid session, paused, expired, no accepted circle, failed stop acknowledgement and tab hidden. Never show a fresh/live marker when data cannot support it.
6. Network: tile failure with list alternative, failed upload with retained draft, failed message with retry, unavailable report submission and disconnected refresh. The screen must differentiate old cached data from current confirmed data.
7. Moderation: empty queue, open item, processing decision, already resolved conflict, hidden moment, account restricted, account reactivated and audit confirmation.
8. Accessibility: logical headings; labels visible; focus ring; keyboard paths; dialog focus trap, Escape and focus return; no color-only state; target size at least 44 px; text contrast aligned with WCAG 2.2 AA; useful image alternatives; no unnecessary repeated icon narration; 200% text zoom; reduced-motion variant.
9. Responsive: verify 360/375/390 mobile, 768 tablet, 1024 and 1440 desktop. A mobile keyboard must not cover the composer or final action. No horizontal page scrolling; admin tables may scroll in their own region. Bottom navigation must not cover list content.

Return a concise screen/state checklist and the missing variants. Keep prototype simulation clearly separate from a claim that backend behavior has been implemented.

END PROMPT 7

## PROMPT 8 Hubungkan prototipe dan siapkan handoff

BEGIN PROMPT 8

Connect the approved CIRCLE screens into a coherent clickable prototype, using the existing IDs and components. Do not change the visual system.

Demonstrate these journeys with explicit back/cancel paths:

J1 Guest: G01 → G02 → sign-in gate → G04 → M01 with location sharing off.
J2 Existing user: G03 → M01 → M04 → M05 → accept invitation → M11 optional consent. Accepting invitation must not skip straight to active sharing.
J3 Location: M01 inactive → M11 select circle/duration → waiting permission → active coordinate or denied state → pause/expiry → no visible precise marker.
J4 Moment: M02 → M03 choose photo/caption/audience/optional fixed place → review → uploading → success → detail and fixed map pin. Include retry and no-location branch.
J5 Chat: authorized detail → M07 → sending → confirmed message or failure/retry. Shared unauthorized moment leads to content-unavailable, not a bypass.
J6 Relationship: M10 request/approve → M06/M07; block or leave circle removes corresponding access and shows a clear reason.
J7 Place: M09 → M14 → share fixed meeting point → open external map, without starting live sharing.
J8 Admin: admin sign-in → A01 → A02 → A05 reason/decision → resolved queue and A04 log; A03 → A06 restriction → updated status and audit.
J9 Logout: M08 → logout → G01; private data is no longer accessible.

For handoff, provide:

- A screen inventory for G01–G04, M01–M14 and A01–A06, distinguishing state variants from new destinations.
- The final color, typography, spacing, radius, elevation and motion tokens.
- Reusable component list and each component's default, focus, disabled, loading, error and success states.
- Responsive behavior and intended mobile/desktop layouts.
- Clear annotations for role, audience, state transitions and sensitive-data visibility.
- A mapping from each screen to PRD functional groups: accounts/profiles, friends/circles, map/location/access, moments/feed/media, chat/places, reports/admin/audit.
- Frontend export or implementation specification compatible with semantic HTML, CSS and Blade translation when available. Do not invent a backend or claim that a prototype enforces authorization.

Check for dead-end buttons, wrong role access, fake live states, inconsistent spacing, ambiguous audiences, missing mobile back actions and incorrect map-marker semantics. Revise those concrete issues before calling the design complete.

END PROMPT 8

---

## Prompt revisi yang terarah

Gunakan salah satu sesuai masalah yang terlihat. Ganti ID layar dan bagian yang perlu diperbaiki secara spesifik.

**Memperbaiki layar tanpa mengubah desain lain**

Refine only [SCREEN ID] and preserve the existing CIRCLE components, palette, typography and navigation. The problem is [specific observed issue]. Change [specific area] so that [desired user outcome]. Keep the privacy rules intact, include the resulting interaction state, and leave all other screens unchanged.

**Memperjelas kontrol lokasi**

Refine M01 and M11 only. Separate permission/session status from coordinate freshness. Make the selected circle, duration, last update and stop action immediately understandable. A stale or inaccurate coordinate must have no precise avatar marker. The design must show that browsing the map and joining a circle do not start sharing. Preserve the visual identity.

**Merapikan pengalaman mobile**

Refine [SCREEN ID] at 375 and 390 pixels. Remove horizontal page overflow, preserve visible labels, ensure all primary touch targets are at least 44 pixels, reserve bottom navigation/safe-area space and keep the final action visible above the keyboard. Use progressive disclosure rather than shrinking all text. Preserve role and audience behavior.

**Merapikan admin**

Refine A02 and A05 for fast desktop review. Clarify open/resolved status, the exact reported object, decision, required reason and conflict state. Keep account restriction separate from hiding a moment. Do not add precise live locations, a private-content browser or a global chat viewer. Retain the established CIRCLE tokens and accessible keyboard behavior.

## Pemeriksaan sebelum desain dipakai

- Tepat tiga level sistem; pemilik circle tidak menjadi level tambahan.
- Semua tombol utama memiliki tujuan, pembatalan dan keadaan gagal yang masuk akal.
- Tidak ada lokasi aktif otomatis, lokasi live palsu, atau akses privat admin tanpa batas.
- Momen dan lokasi perangkat berbeda objek, simbol dan konteks waktu.
- Label dan seluruh microcopy berbahasa Indonesia.
- Pengalaman mobile user/guest dan desktop admin sama-sama lengkap.
- Fitur P1 tidak menyamar sebagai fitur P0 yang sudah bekerja.
- Desain final dicocokkan kembali dengan FR dan kriteria penerimaan PRD sebelum dipindahkan ke Laravel.
