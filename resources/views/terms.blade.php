@extends('layouts.site')

@section('title', 'Terms of Use | Braille Recognition')
@section('description', 'Terms of use for the Braille Recognition braille translator app.')

@section('head')
<style>
.plan-table{width:100%;border-collapse:separate;border-spacing:0;margin:8px 0 24px;border-radius:16px;overflow:hidden;box-shadow:inset 0 0 0 1px var(--line);font-size:16px}
.plan-table th,.plan-table td{text-align:left;padding:14px 18px;border-bottom:1px solid var(--line)}
.plan-table tr:last-child td{border-bottom:0}
.plan-table th{background:var(--alt);color:var(--ink);font-weight:600;font-size:14px}
.plan-table td:last-child{color:var(--ink);font-weight:600}
</style>
@endsection

@section('content')
<section class="page-hero center">
  <div class="wrap">
    <img class="icon" src="/landing/icon.png" alt="">
    <h1>Terms of Use</h1>
    <p class="lead">These terms govern your use of BrailleRecognition, including the Braille Premium subscriptions and the one-time Lifetime purchase.</p>
    <span class="chip">These terms are effective as of December 7, 2026</span>
  </div>
</section>

<section class="page-body">
  <div class="wrap">
    <article class="card doc">
<p>
    <strong>Braille Recognition</strong> (in the stores: Braille Translator &amp; Scanner; "the App") is provided by
    <strong>AL-FOCUS TECH LLC</strong>. By downloading or using the App you agree to these Terms
    of Use. If you do not agree, please do not use the App.
</p>

<h2>License</h2>
<p>
    The App is licensed to you, not sold. You are granted a non-exclusive, non-transferable
    license to use the App on devices that you own or control. You may not resell, redistribute,
    reverse-engineer, or attempt to extract the source code of the App.
</p>
<p>
    Copies obtained from the Apple App Store are additionally governed by Apple's Licensed
    Application End User License Agreement, which is incorporated here by reference and available
    at
    <a href="https://www.apple.com/legal/internet-services/itunes/dev/stdeula/" target="_blank"
        rel="noopener noreferrer">https://www.apple.com/legal/internet-services/itunes/dev/stdeula/</a>.
    Copies obtained from Google Play are additionally governed by the Google Play Terms of
    Service.
</p>

<h2>Accounts</h2>
<p>
    The App uses an account. If you do not sign in with Apple or Google, it creates an anonymous
    account for you. You are responsible for keeping your credentials secure and for
    activity that occurs under your account. We may suspend accounts used for abuse, automated
    scraping, or attempts to circumvent usage limits.
</p>

<h2>Free Translations</h2>
<p>
    You receive <strong>3 free translations</strong>. They are counted per account and per device, so
    a new account or a reinstall on the same device does not add more, and deleting a scan does not
    give one back. Once they are used, continued translation requires Braille Premium.
</p>

<h2>Braille Premium</h2>
<p>
    Braille Premium unlocks unlimited translations and your full translation history. It is offered
    as an auto-renewable subscription (Monthly or Yearly) or as a one-time purchase (Lifetime).
</p>

<table class="plan-table">
    <thead>
        <tr>
            <th>Plan</th>
            <th>Length</th>
            <th>Price</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>Braille Premium Monthly</td>
            <td>1 month, renews</td>
            <td>US$4.99</td>
        </tr>
        <tr>
            <td>Braille Premium Yearly</td>
            <td>1 year, renews</td>
            <td>US$29.99</td>
        </tr>
        <tr>
            <td>Braille Premium Lifetime</td>
            <td>One-time payment</td>
            <td>US$59.99</td>
        </tr>
    </tbody>
</table>

<p>
    These are the prices in the United States; they vary by territory. The exact price and billing period
    that apply to you are always displayed on the purchase screen inside the App before you
    confirm.
</p>
<ul>
    <li>Payment is charged to your Apple ID or Google Play account at confirmation of purchase.</li>
    <li>
        A Monthly or Yearly subscription <strong>renews automatically</strong> unless auto-renew is turned off at
        least <strong>24 hours before the end of the current period</strong>.
    </li>
    <li>
        For a subscription, your account is charged for renewal within 24 hours prior to the end of the current
        period, at the price of the plan you selected.
    </li>
    <li>
        You can manage or cancel your subscription in your account settings after purchase — on
        iOS: <em>Settings → your name → Subscriptions</em>; on Android:
        <em>Google Play → Payments and subscriptions</em>. Deleting the App does not cancel a
        subscription.
    </li>
    <li>
        Where a free trial is offered, any unused portion of it is forfeited when a subscription
        is purchased.
    </li>
    <li>
        Lifetime is paid once. It does not renew, has no free trial, and does not cancel a subscription
        you already have; cancel that subscription yourself in your store account settings.
    </li>
</ul>

<h2>Refunds</h2>
<p>
    Purchases are processed by Apple or Google, not by us, and refunds are handled under the
    respective store's policy. For the App Store, submit requests at
    <a href="https://reportaproblem.apple.com" target="_blank"
        rel="noopener noreferrer">reportaproblem.apple.com</a>.
</p>

<h2>Acceptable Use</h2>
<p>
    You agree not to use the App to upload unlawful content, to infringe the rights of others, or
    to interfere with the operation of the service. Images you submit are processed to produce a
    translation and are handled as described in our
    <a href="{{ route('privacy.policy') }}">Privacy Policy</a>.
</p>

<h2>Accuracy Disclaimer</h2>
<p>
    Braille recognition is automated and may be inaccurate or incomplete. The App is provided "as
    is", without warranties of any kind. Please do not rely on its output where an error could
    cause harm — including medical, legal, financial, or safety-critical contexts — without
    independent verification by a qualified person.
</p>

<h2>Limitation of Liability</h2>
<p>
    To the maximum extent permitted by applicable law, AL-FOCUS TECH LLC is not liable for
    indirect, incidental, or consequential damages arising from your use of the App. Nothing in
    these Terms limits liability that cannot be limited by law.
</p>

<h2>Changes and Termination</h2>
<p>
    We may update these Terms from time to time. Material changes will be reflected in the
    effective date above, and continued use of the App after that date constitutes acceptance. We
    may discontinue the service or terminate accounts that breach these Terms.
</p>

<h2>Privacy</h2>
<p>
    Our handling of personal data is described in our
    <a href="{{ route('privacy.policy') }}">Privacy Policy</a>.
</p>

<h2>Contact Us</h2>
<p>
    If you have any questions about these Terms of Use, do not hesitate to contact us at
    <a href="mailto:info@alfocus.uz">info@alfocus.uz</a>.
</p>
    </article>
  </div>
</section>
@endsection
