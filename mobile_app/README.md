# Gyanoday Vidya Niketan — Parent Portal Mobile App

Flutter mobile application for parents of **Gyanoday Vidya Niketan (Deorbija, Bemetara C.G.)** connected to `http://gyanodayvidyaniketan.com/school/api/v1`.

## Features
- **Parent Authentication (Zero SMS Cost)**:
  - **First-Time Verification**: Sign in with Registered Parent Mobile (`father_mobile` or `mother_mobile` on an `Approved` admission) + Child Date of Birth or Admission Number.
  - **Quick PIN Login**: Set a 4–6 digit security PIN inside the app for instant returning login.
  - **Multi-Child Switcher**: Parents with multiple enrolled children can switch profiles from the header bar.
- **Dashboard & Progress Trend (`Home`)**:
  - Student ID card, current session/class/roll number, latest score, class rank, progress trend bar chart, and subject-wise score bars.
- **Examinations & Report Cards (`Progress`)**:
  - Published Quarterly / Half-Yearly / Annual / custom exam breakdowns, consolidated report matrix, and downloadable PDF marksheet viewer/printer.
- **School Hub (`School Hub`)**:
  - Published Academic Calendars (with PDF/document viewer), Academics Programme overview, Our Facilities highlights, and Faculty directory.
- **Student Profile & Settings (`Profile`)**:
  - Full student/parent details, Change PIN, School Website link, and Sign Out.

## Local Development & Running
```bash
cd mobile_app
flutter pub get
flutter analyze
flutter test
```

### Run on Chrome (Web) or Device
```bash
flutter run -d chrome
```
Or override API URL for local XAMPP development:
```bash
flutter run --dart-define=API_BASE_URL=http://10.0.2.2/school/api/v1
```
(You can also tap the ⚙️ Settings icon on the Login screen inside the app to switch the API URL dynamically.)

### Building Android Release APK
Ensure Android SDK `cmdline-tools` and SDK licenses (`flutter doctor --android-licenses`) are installed via Android Studio, then run:
```bash
flutter build apk --release
```
Output APK: `build/app/outputs/flutter-apk/app-release.apk`.
