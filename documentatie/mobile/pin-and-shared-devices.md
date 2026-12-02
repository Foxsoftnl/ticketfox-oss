---
title: "Mobile app: personal or shared device and the PIN"
description: "After signing in to the app, you choose whether it is your own phone (stay signed in with a PIN) or a device you share with colleagues (automatic sign-out)."
source: "mobiel-pincode-en-gedeeld-apparaat"
---

# Mobile app: personal or shared device and the PIN

You don't want to sign in again every day on a phone that only you use. A tablet used by the whole team, on the other hand, should not stay signed in. That's why TicketFox Mobile asks what kind of device it is after you sign in. On your own device you stay signed in and unlock the app with a 6-digit PIN. On a shared device you are signed out automatically when the app hasn't been used for a while.

## Before you start

- The administrator decides in *Settings → Functional settings → Mobile app*, block **Devices**, whether the app asks this question, whether the PIN is used and after how many minutes the app locks or signs out. If *Ask whether it is a personal or shared device* is off, you don't get this question and the app doesn't ask for a PIN either.
- The PIN only applies to TicketFox on that one device. It is not your password.

## Setting up your own device with a PIN

1. Sign in to the app. You see *Welcome, …* with your first name.
2. Tap **My own device**.
3. Under **Choose a PIN**, enter 6 digits.
4. Enter the same digits again under **Repeat your PIN**.

You now stay signed in on this device. The app asks for your PIN:

- every time you open the app, if *Personal device: always ask for the PIN when opening the app* is on (on by default);
- when you haven't used the app for a while. By default that is 15 minutes.

A PIN that is too easy to guess, such as six identical digits or a sequence like 123456, is refused.

## Shared device

1. Sign in to the app.
2. Tap **Shared device**.

You don't stay signed in longer than this session. If the app isn't used for a while (30 minutes by default), TicketFox signs you out. On the sign-in screen you then see: *You have been signed out because the app was not used for a while (shared device).* At the end of your shift, sign out yourself via **More → Log out**.

## Unlocking

1. Enter your PIN under **Enter your PIN**.
2. You return to the screen you were on.

After 5 wrong attempts TicketFox forgets the device and you have to sign in again. You then choose a new PIN.

## Forgotten your PIN or want a different kind of device

- On the unlock screen, tap **Forgot your PIN? Sign in again**. You sign in again and choose a new PIN.
- To switch from personal to shared or the other way round, tap **More → Set up device again**. You sign in again here as well.

## Lost your phone: forgetting the device from the computer

1. On the desktop workspace, click your avatar at the top right and choose **Settings**.
2. Go to **Security**. Under **Mobile devices** you see your phones and tablets, with the type (*Own device with PIN*, *Own device* or *Shared device*) and when they were last used.
3. Click **Forget** next to the device. Someone has to sign in again on that device afterwards.

## Common problems

- **"The PINs do not match. Try again."** – the second entry didn't match the first. Choose the PIN again.
- **"This PIN is too easy to guess. Choose another one."** – choose a less predictable combination.
- **"Incorrect PIN. … attempts left."** – after 5 wrong attempts you have to sign in again (*Wrong PIN too many times. Sign in again.*).
- **The app asks for the PIN too often** – the administrator can increase *Personal device: lock after (minutes not used)* or turn off *Personal device: always ask for the PIN when opening the app*.

## See also

- [TicketFox Mobile: installing the app on your phone or tablet and signing in](/mobile/install-and-log-in)
- [Setting up the mobile app for the whole environment](/mobile/environment-settings)
- [Your own account: password, two-factor authentication, passkey and display](/getting-started/your-account)
- [Account locked or password forgotten](/security/account-locked)
