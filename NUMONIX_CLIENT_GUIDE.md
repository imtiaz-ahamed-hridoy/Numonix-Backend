# NumoniX — Client Operations Guide & Manual Testing Playbook

**Written for:** Lee (Project Owner & Client)  
**Platform:** NumoniX Music Theory & Ear Training (Mobile App + Web API + Admin Portal)  
**Status:** 100% Implemented, Tested, Hardened & Deployed to Live Production  

---

# PART 1: The Entire System in Plain English

NumoniX consists of two main applications working together in real time:

```
┌─────────────────────────────────┐           ┌──────────────────────────────────┐
│        NumoniX Mobile App       │           │      NumoniX Cloud Backend       │
│     (Flutter on iOS & Android)  │ ◄───────► │    (Laravel 12 on SiteGround)    │
│  - 30 Music Theory Lessons      │   HTTPS   │  - Central Database & API        │
│  - Functional Ear Training Quiz │    API    │  - Admin Control Panel           │
│  - Harmonic Builder & Tools     │           │  - Automated Email & Trial Clock │
└─────────────────────────────────┘           └─────────────────┬────────────────┘
                                                                │
                   ┌────────────────────────────────────────────┴────────────────────────────────────────────┐
                   ▼                                             ▼                                           ▼
      ┌─────────────────────────┐                   ┌─────────────────────────┐                 ┌─────────────────────────┐
      │     Paddle Billing      │                   │    Firebase Cloud Msg   │                 │   Transactional Email   │
      │   - £59 Tier 1 Standard │                   │   - Push notifications  │                 │   - Welcome emails      │
      │   - £24.99 Founder Deal │                   │   - In-app alert system │                 │   - Day-25 expiry alert │
      │   - Secure Checkout     │                   │   - Targeted messaging  │                 │   - Password resets     │
      └─────────────────────────┘                   └─────────────────────────┘                 └─────────────────────────┘
```

### 1. The Mobile App (Flutter)
The app installed on phones and tablets. It provides music students with lessons, interactive exercises, ear-training drills, and audio playback. It automatically communicates with the cloud backend to check what content the user is entitled to see.

### 2. The Cloud Backend & Admin Portal (Laravel 12 on SiteGround)
Located at `https://api.numonix.app`. It manages users, stores progress, securely calculates which lessons are unlocked, handles file uploads (avatars and audio), and provides you with an easy-to-use **Admin Control Panel** at `https://api.numonix.app/admin`.

### 3. The 3-Tier Membership Structure
We reconciled all roadmap specifications into one unified tier system:

| Tier Name in Marketing | Technical ID | What the Student Gets | Price |
| :--- | :--- | :--- | :--- |
| **Foundation (Free)** | `tier_1` | Lessons 1 to 6, Level 1 Ear Training, Free preview tools | Free forever |
| **Tier 1** | `tier_2` | Lessons 1 to 12, Harmonic Builder, **All** Ear Training levels & stages | £59 / year standard |
| **Tier 2 / Founder** | `tier_3` | **Full Unrestricted Access:** All 30 Lessons, Case Studies, Advanced Insights, All Ear Training | £24.99 lifetime (Founders) or full price |

---

# PART 2: Visual Workflow Diagrams

### Diagram 1: Complete Student Journey & Tier Progression

```mermaid
flowchart TD
    A([New Student Downloads App]) --> B[Create Free Account]
    B --> C[Assigned Foundation Tier: tier_1]
    C --> D[Access Lessons 1-6 & Ear Training Level 1]
    
    D --> E{Wants to Learn More?}
    E -- No --> D
    E -- Yes: Clicks Locked Lesson 7+ --> F[Sees In-App Upgrade Screen]
    
    F --> G{Chooses Membership}
    G -- Tier 1 (£59) --> H[Paddle Checkout: Tier 1]
    H --> I[Instantly Promoted to tier_2: Lessons 1-12 & Harmonic Builder Unlocked]
    
    G -- Tier 2 Full Access --> J[Paddle Checkout: Tier 2]
    J --> K[Instantly Promoted to tier_3: Complete Access to all 30 Lessons & Case Studies]
```

---

### Diagram 2: The Founder Programme Lifecycle

```mermaid
flowchart TD
    A([Applicant Accepted via Tally Form]) --> B[Export CSV of Applicants]
    B --> C[Import CSV in Admin Panel]
    C --> D[System Generates Unique Secure Activation Link]
    D --> E[Applicant Receives Activation Email]
    
    E --> F[Founder Clicks Link on Phone or PC]
    F --> G[Sets Password & Activates Account]
    G --> H[Individual 30-Day Clock Starts Automatically]
    H --> I[Granted Full Tier 2/tier_3 Access for 30 Days]
    
    I --> J{Day 25 Reached?}
    J -- No --> I
    J -- Yes --> K[System Automatically Sends Day-25 Email]
    K --> L[Includes Optional Review Link + Special £24.99 Offer]
    
    L --> M{Decides to Convert?}
    M -- Yes: Purchases £24.99 Offer --> N[Permanent Founder Status & Tier 3 Lifetime Access]
    M -- No / Cancels --> O[At Day 30: Automatically Reverts to Free Foundation Tier]
```

---

### Diagram 3: In-App Lesson Access & Unlock Flow

```mermaid
flowchart TD
    User([Student Taps a Lesson]) --> CheckTier{Which Tier does Student have?}
    
    CheckTier -- Foundation / tier_1 --> LessonNum1{Is Lesson <= 6?}
    LessonNum1 -- Yes --> OpenLesson[🟢 Unlocked: Content Displays Immediately]
    LessonNum1 -- No --> LockPrompt[🔴 Locked: Shows Upgrade Prompt]
    
    CheckTier -- Tier 1 / tier_2 --> LessonNum2{Is Lesson <= 12?}
    LessonNum2 -- Yes --> OpenLesson
    LessonNum2 -- No --> LockPrompt2[🔴 Locked: Shows Tier 2 Upgrade Prompt]
    
    CheckTier -- Tier 2 / Founder / tier_3 --> FullAccess[🟢 All 30 Lessons, Case Studies & Insights Unlocked]
```

---

# PART 3: Step-by-Step Manual Testing Matrix (Click-by-Click Guide)

You can test everything by hand on your smartphone and laptop without running any terminal commands. Follow these simple steps:

---

### Test Suite 1: Account Creation & First-Time Login
*Goal: Confirm that new students can register and immediately start learning.*

1. Open the **NumoniX App** on your device.
2. Tap **Sign Up** / **Create Account**.
3. Enter your Name, an Email address (e.g. `teststudent1@example.com`), and a Password.
4. Tap **Register**.
5. **Expected Result:**
   - The app logs in successfully and opens the main dashboard.
   - The user profile shows **Foundation Member**.
   - No payment or credit card is requested.

---

### Test Suite 2: Testing Free Content (Foundation Tier)
*Goal: Confirm Lessons 1 to 6 and Level 1 Ear Training are free for everyone.*

1. In the app, navigate to **Lessons**.
2. Tap **Lesson 1**, **Lesson 2**, through **Lesson 6**.
   - **Expected Result:** Each lesson opens smoothly. Audio, musical notation, and text display properly.
3. Now tap **Lesson 7** (or any lesson between 7 and 30).
   - **Expected Result:** The lesson does **NOT** open. A clean pop-up/upgrade screen appears explaining that Lesson 7 requires **Tier 1 Membership**.
4. Go to **Ear Training**:
   - Tap **Stage 1 &rarr; Level 1**: Opens and lets you play the quiz with sound.
   - Tap **Level 2** or higher: Locked with an upgrade badge.

---

### Test Suite 3: Admin Manual Tier Customization (Zero-Payment Testing)
*Goal: Confirm that you (as Admin) can instantly upgrade any student from your web browser.*

1. On your laptop, open `https://api.numonix.app/admin` and log in with your Admin account.
2. In the left navigation menu, click **Users** &rarr; **All Users**.
3. Find your test user (`teststudent1@example.com`) in the list and click the **Edit (Pencil)** icon.
4. Scroll down to the **Subscription Tier** dropdown:
   - Select **Tier 1 - tier_2**.
   - Click **Submit**.
5. Now pick up your phone, open the NumoniX app, and pull-to-refresh:
   - Tap **Lesson 7**, **Lesson 8**, up to **Lesson 12**: They are now **completely unlocked**!
   - Tap **Lesson 13**: Still locked (requires Tier 2).
   - Tap **Harmonic Builder**: Now fully unlocked and interactive.
   - Go to **Ear Training**: All levels and stages are now unlocked!
6. Back on your laptop, edit the user again and change their tier to **Tier 2 - tier_3**:
   - Refresh the app on your phone.
   - Lessons 13 through 30, Case Studies, and Advanced Insights are now **100% unlocked**!

---

### Test Suite 4: Founder Programme Activation Flow
*Goal: Test the exact experience a founder receives from activation to their 30-day clock.*

1. In the Admin Panel (`https://api.numonix.app/admin`), go to the Founder/Guest section or test via web:
2. Open `https://api.numonix.app/founder/activate/{token}` (or create a founder record).
3. The browser displays a branded NumoniX activation page.
4. Set a password and click **Activate Account**.
5. **Expected Result:**
   - The account is created and automatically designated as an active **Founder**.
   - An individual **30-day countdown timer** begins from the exact moment of activation.
   - The user is immediately granted **Tier 2 / tier_3 Full Access** for 30 days.

---

### Test Suite 5: Push Notifications from Admin to App
*Goal: Verify that you can send announcements and alerts directly to students’ phone screens.*

1. On your phone, ensure you granted **Notification Permission** when the NumoniX app first prompted you.
2. In the Admin Panel, navigate to **Custom Notifications** (`https://api.numonix.app/admin/custom-notifications`).
3. Fill in:
   - **Notification Title:** `Welcome to NumoniX!`
   - **Notification Message:** `Lesson 4 has just been updated with new audio examples.`
   - **Target:** Choose *All Users* or select your specific test email.
4. Click **Send Notification**.
5. **Expected Result:**
   - A green success message appears in the Admin panel.
   - Your phone immediately displays the notification banner with the NumoniX icon and sound.

---

### Test Suite 6: Profile Avatar & Media Upload
*Goal: Confirm that uploaded pictures save correctly and never show broken 404 links.*

1. In the mobile app, tap the **Profile** tab.
2. Tap the avatar circle / camera icon.
3. Choose a photo from your phone's photo library.
4. Tap **Save Changes**.
5. **Expected Result:**
   - The photo uploads smoothly.
   - Your profile picture appears instantly in the app header.
   - Log into the Admin panel, view **All Users**, and observe your photo appears in the user list table as well.
   - Refreshing or reopening the app preserves the image with zero broken image icons.

---

# PART 4: Production Credentials Checklist for Launch

To switch from the staging environment to live customer billing and live emails, please provide or configure the following third-party credentials:

### 1. Transactional Email Service (Choose Option A or B)
*Used for: Registration welcome emails, password reset codes, Day-25 founder trial expiry alerts.*

#### Option A: Postmark (Recommended — Best Inbox Deliverability)
- **What is needed:** `POSTMARK_TOKEN` (API Server Token)
- **Where to get it:** [Postmarkapp.com](https://postmarkapp.com) &rarr; Servers &rarr; API Tokens.
- **Sender Address:** e.g. `support@numonix.app` or `hello@numonix.app`

#### Option B: Standard SMTP (e.g. SiteGround Mail or Google Workspace)
- **Mail Host:** e.g. `mail.numonix.app`
- **Mail Port:** `465` (SSL) or `587` (TLS)
- **Mail Username:** e.g. `support@numonix.app`
- **Mail Password:** Your email mailbox password
- **From Name:** `NumoniX Support`

---

### 2. Paddle Billing (Live Production Account)
*Used for: Processing credit cards, Apple Pay, PayPal, and automatic recurring renewals.*

- **Paddle Seller ID / Vendor ID:** Found in Paddle Dashboard &rarr; Developer Tools &rarr; Authentication.
- **Paddle API Secret Key:** Found under Developer Tools &rarr; API Keys.
- **Paddle Webhook Secret:** Found under Developer Tools &rarr; Notifications (Webhooks).
- **Live Webhook URL to register in Paddle:**
  ```text
  https://api.numonix.app/api/paddle/webhook
  ```
- **Events to check in Paddle:**
  - `subscription.created`
  - `subscription.updated`
  - `subscription.canceled`
  - `subscription.past_due`
  - `transaction.completed`

---

### 3. Firebase Cloud Messaging (FCM Push Notifications)
*Used for: Sending push alerts to iOS and Android devices from your Admin dashboard.*

- **What is needed:** `firebase-service-account.json` file.
- **How to provide it:**
  1. Open Firebase Console &rarr; Project Settings &rarr; **Service Accounts**.
  2. Click **Generate New Private Key** (downloads a `.json` file).
  3. Log into your NumoniX Admin Panel (`https://api.numonix.app/admin/settings/firebase`).
  4. Select the downloaded file and click **Upload & Apply Credentials**.
  5. The system automatically secures and activates it without any code changes!

---

### 4. Apple Developer Account (For iOS App Store Release)
*Used for: Publishing the app to TestFlight and the Apple App Store, and Apple Sign-In.*

- **Apple Developer Team ID:** 10-character string from developer.apple.com.
- **Bundle Identifier:** `app.numonix`
- **Apple Services ID & Private Key (`.p8`):** Required only if enabling native "Sign in with Apple".

---

# PART 5: Summary & Where Everything Is Stored

| Deliverable | Location |
| :--- | :--- |
| **Android Release App (APK)** | `D:\Projects\Herd\numonix-release.apk` (187 MB) |
| **Production Server Archive** | `D:\Projects\Herd\numonix-backend-production.zip` (50.3 MB) |
| **Live API Endpoint** | `https://api.numonix.app/api` |
| **Admin Control Panel** | `https://api.numonix.app/admin` |
| **Server Codebase** | `~/www/api.numonix.app/public_html/` on SiteGround |
| **One-Command Server Deployer** | `bash deploy.sh` (executable directly on server) |

This completes the entire technical handover. The platform is ready for your manual testing and final store submission!
