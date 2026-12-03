@extends('layouts.site')

@section('title', 'Delete your account | Braille Recognition')
@section('description', 'Request deletion of your Braille Recognition account and data.')
@section('robots', 'noindex, follow')

@section('head')
<style>
.field{margin-bottom:22px}
.field label{display:block;margin-bottom:8px;font-weight:600;font-size:15px}
.field input,.field select,.field textarea{width:100%;padding:14px 18px;border-radius:16px;border:1px solid var(--line);background:var(--field);color:var(--ink);font:inherit;font-size:16px;transition:border-color .2s,box-shadow .2s}
.field input,.field select{height:54px}
.field textarea{resize:vertical;min-height:128px;line-height:1.5}
.field select{appearance:none;-webkit-appearance:none;padding-right:48px;cursor:pointer;
  background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2355687A' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
  background-repeat:no-repeat;background-position:right 16px center;background-size:20px}
.field input::placeholder,.field textarea::placeholder{color:var(--muted);opacity:.7}
.field input:focus,.field select:focus,.field textarea:focus{outline:none;border-color:var(--brand);box-shadow:0 0 0 4px var(--brand-soft)}
.field small{display:block;margin-top:8px;color:var(--muted);font-size:14px}
.alert{padding:16px 20px;border-radius:16px;margin-bottom:24px;font-size:16px}
.alert ul{margin:0;padding-left:20px}
.alert-success{background:var(--ok-bg);color:var(--ok-ink)}
.alert-error{background:var(--bad-bg);color:var(--bad-ink)}
.notice{margin:6px 0 28px;padding:18px 20px;border-radius:16px;background:var(--warn-bg);color:var(--warn-ink);font-size:15px}
.notice ul{margin:8px 0 0 20px}
.notice li{margin-bottom:4px}
.submit{width:100%;height:54px;font-size:16px}
.back{display:flex;justify-content:center;margin-top:8px}
.back a{color:var(--brand-ink);font-weight:600}
</style>
@endsection

@section('content')
<section class="page-hero center">
  <div class="wrap">
    <img class="icon" src="/landing/icon.png" alt="">
    <h1>Delete Your Profile</h1>
    <p class="lead">We're sorry to see you go. If you'd like to delete your BrailleRecognition account and all associated data, please fill out the form below. We will process your request within 30 days.</p>
  </div>
</section>

<section class="page-body">
  <div class="wrap">
    <div class="card narrow">
      @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
      @endif

      @if (session('error'))
        <div class="alert alert-error">{{ session('error') }}</div>
      @endif

      @if ($errors->any())
        <div class="alert alert-error">
          <ul>
            @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
        </div>
      @endif

      @if (!session('success'))
        <form method="POST" action="{{ route('profile.deletion.submit') }}">
          @csrf
          <div class="field">
            <label for="email">Email Address *</label>
            <input type="email" id="email" name="email" required autocomplete="email"
              placeholder="Enter your registered email" value="{{ old('email') }}">
            <small>Please provide the email address you used to register with BrailleRecognition.</small>
          </div>

          <div class="field">
            <label for="reason">Reason for Deletion (Optional)</label>
            <select id="reason" name="reason">
              <option value="">Select a reason</option>
              <option value="no_longer_needed" {{ old('reason') == 'no_longer_needed' ? 'selected' : '' }}>No longer need the app</option>
              <option value="privacy_concerns" {{ old('reason') == 'privacy_concerns' ? 'selected' : '' }}>Privacy concerns</option>
              <option value="switching_apps" {{ old('reason') == 'switching_apps' ? 'selected' : '' }}>Switching to another app</option>
              <option value="technical_issues" {{ old('reason') == 'technical_issues' ? 'selected' : '' }}>Technical issues</option>
              <option value="other" {{ old('reason') == 'other' ? 'selected' : '' }}>Other</option>
            </select>
          </div>

          <div class="field">
            <label for="additional_info">Additional Information (Optional)</label>
            <textarea id="additional_info" name="additional_info"
              placeholder="Please share any feedback or additional details...">{{ old('additional_info') }}</textarea>
          </div>

          <div class="notice">
            <strong>Important Notice:</strong>
            <ul>
              <li>Deleting your account will permanently remove all your data</li>
              <li>This action cannot be undone</li>
              <li>We will process your request within 30 days</li>
              <li>You will receive a confirmation email once completed</li>
            </ul>
          </div>

          <button type="submit" class="btn submit">Submit Deletion Request</button>
        </form>
      @else
        <div class="back"><a href="/">← Back to Home</a></div>
      @endif
    </div>
  </div>
</section>
@endsection
