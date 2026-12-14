# Amour & Soul — dating platform (PHP + MySQL + vanilla JS)

## Run on XAMPP (2 minutes)
1. Copy this folder to `C:\xampp\htdocs\amour-soul`
2. Start **Apache** and **MySQL** in the XAMPP control panel
3. Open http://localhost/amour-soul/install.php (creates the database, tables and demo data)
4. Open http://localhost/amour-soul/ and log in:
   - Member: `demo@amoursoul.test` / `demo1234`
   - Admin:  `admin@amoursoul.test` / `admin1234`

Internet is needed for Google Fonts and icons (Playfair Display, Plus Jakarta Sans, Material Symbols).

## Hosting
1. Create a MySQL database and user in cPanel, import `database/schema.sql` (remove the first two lines
   `CREATE DATABASE` / `USE` if your host does not allow them), or run `install.php` once.
2. Edit `config/config.php`: DB credentials, `BASE_URL` ('' if at domain root), `MPESA_TILL`, prices, `DEBUG=false`.
3. **Delete `install.php`**, change both demo passwords, make sure `uploads/` is writable (755/775).
4. Serve over HTTPS (voice notes need a secure context).

## Pages
index · discover · matches · feed · messages · profile · vip · login/register · admin/index.php · api.php (all AJAX)

## Settings you may want to change (`config/config.php`)
- `MPESA_WHATSAPP`: the WhatsApp number that receives VIP payment codes (now 254797948640)
- `MPESA_TILL` / `MPESA_NAME`: the till shown to members when they pay
- `CONTACT_EMAIL`: inbox for the Contact form (sent through formsubmit.co). **The first message triggers a one-time activation email from FormSubmit. Click the link in it, and later messages arrive normally.**

## Upgrading from the first version
Copy the new files over the old ones and open `install.php` again. It adds the new tables and columns without touching your data.

## v6 highlights
- **Slideshow with real photos**: open the admin dashboard, find *Landing page slideshow*, and upload a photo for any of the six slides (landscape, at least 1600 by 900, JPG/PNG/WebP up to 8MB). Large photos are shrunk automatically. Remove a photo to go back to the default artwork.
- **Animated slideshow**: word-by-word headline reveal, a slow Ken Burns zoom in a different direction per slide, a light sweep between slides and gentle mouse parallax.
- **Contact form**: inline validation, full server-side sanitizing, and spam protection. Every message is saved in the admin *Inbox and email delivery* panel and emailed to the address in `CONTACT_EMAIL` through FormSubmit. Sign-ups, VIP payment codes and reports are emailed too (never passwords).
- **FormSubmit setup (one time)**: the first message makes FormSubmit email you an *Activate Form* link. Open it (check Spam), click it, then press *Retry waiting* in the admin inbox.
- **Discover** redesigned with a filter panel, active-filter chips, labelled actions and a first-time tip. **How it works** is now a connected journey stepper.

## v5 highlights
- **Landing page rebuilt**: bolder headlines, image-led feature cards, how it works, an **auto-playing members carousel** (seamless loop, drag or swipe, pauses on hover), a cities section, and a call-to-action band.
- **Messenger redesigned**: one clean panel with conversation search and an unread filter, day separators, grouped bubbles, a compact composer, and a slide-out details panel (WhatsApp consent, safe date share, mute and block).
- **Search**: a proper search bar in the top bar and a command-style palette with browse-by-city, intention and interest, keyboard navigation (press `/`).
- Fixed the blank gap above the empty Discover state.

## v4 highlights
- **Member dashboard** with a left link panel and a main window: key numbers, top matches, recent chats, upcoming dates and salons, and a profile-strength checklist. Members land here after login.
- **Smooth swipe deck**: drag physics with momentum, the next card rises as you drag, requests save in the background, and batches load automatically. Filters, grid view, rewind and the profile drawer never reload the page.
- **Matches** switch profiles and act on likes without reloading.
- **Cleaner landing page**: a plain full-width slideshow (autoplay, swipe or arrow keys), one search bar, how it works, members, safety and VIP. Fake testimonials and duplicate sections were removed.
- Sidebar becomes a slide-out menu on phones, and filters collapse behind a button.

## v3 highlights
- **Landing slideshow** with six scenes, each linking to the relevant page or section. To use your own photos, save them as `assets/img/slides/1.jpg` to `6.jpg`, in slide order (they replace the illustrations automatically).
- **First-visit spinner**: shown once per browser. Add `?preload=1` to any URL to preview it again.
- **Toasts** for actions, a **welcome greeting** on login, and **confirmation dialogs** for sign out, delete, block and mute.
- **No emoji anywhere in the interface**: professional icons only. Reactions, vibes and salons use icons.
- **Fully responsive** from 320px phones to 4K screens, with a mobile menu and a chat that switches between list and conversation.
- **New pages**: Privacy, Terms, Safety, Well-being, Consent, Member conduct, About and Contact.
- New logo in `assets/img/logo.svg`.

## v2 highlights
- **Swipe deck**: drag cards, or use left arrow to pass, up arrow for a super spark, right arrow to like; grid view toggle; rewind last swipe (VIP)
- **Full profile pages** with photo gallery, compatibility breakdown and one-tap icebreakers
- **Compatibility quiz** (8 questions) that sharpens every match score
- **Date planner** in chat: propose, accept or decline, add to calendar (.ics), open the map
- **Safe date share**: live check-in link for a trusted friend, with an "I'm safe" button
- **Insights**: 7-day views and likes chart, who viewed you (VIP), 30-minute profile boost (VIP)
- **Photo verification**: members upload a selfie, admin approves in the dashboard
- **Vibe status**, 6-photo gallery, emoji picker, unsend messages
- **Search palette** (press `/` or Ctrl+K), confetti on match, page transitions
- **Installable app** (PWA): "Add to Home Screen" on Android and desktop Chrome

## Features from the first version
- Compatibility engine (values / communication / life goals) with radar chart
- Mutual-match gating: chat only unlocks when both people like each other
- Real voice intros and voice notes (browser recorder), photo messages, typing indicator, read receipts
- Voluntary WhatsApp handoff: number unlocks only after both consent, revocable
- Super Sparks (1/day free, unlimited VIP), compliment note with a like
- Moments / 24h stories, reactions, comments, matches-only posts
- Daily soul question, weekly poll, Sanctuary Salons with RSVP
- Dark mode, notifications, block/report, incognito read receipts (VIP)
- VIP via manual M-Pesa till + confirmation code, approved in the admin dashboard
- Admin: verify members, approve payments, view reports, add salons and daily questions

## Security notes
PDO prepared statements, bcrypt, CSRF tokens on every POST, upload extension whitelist, PHP execution disabled in `uploads/`.
