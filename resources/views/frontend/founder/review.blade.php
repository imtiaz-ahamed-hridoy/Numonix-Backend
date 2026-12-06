<!doctype html>
<html lang="en-GB">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>NumoniX | Founding Member Feedback</title>
    <style>
        :root{--navy:#122f51;--ink:#060c18;--blue:#0c4175;--muted:#526174;--line:#d9e1ea;--paper:#f6f8fb}
        *{box-sizing:border-box}
        body{margin:0;background:var(--paper);color:var(--navy);font:16px/1.6 system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif}
        [hidden]{display:none!important}
        header{background:#fff;color:var(--navy);text-align:center;padding:28px 24px 32px;border-bottom:1px solid var(--line)}
        header img{display:block;width:225px;max-width:78%;height:auto;margin:0 auto 14px}
        h1,h2{font-family:Georgia,serif;font-weight:600;line-height:1.25;margin:0}
        h1{font-size:clamp(26px,4vw,34px)}
        header p{max-width:540px;margin:14px auto 0;color:var(--muted);font-size:15px}
        header .meta{font-size:12px;color:var(--muted);letter-spacing:.02em;margin-top:18px}
        main{max-width:760px;padding:32px 20px 52px;margin:auto}
        .progress-row{display:flex;justify-content:space-between;font-size:12px;color:var(--muted);font-weight:600;margin-bottom:9px}
        progress{width:100%;height:6px;border:0;display:block;appearance:none;border-radius:10px;overflow:hidden;background:#dce4ee}
        progress::-webkit-progress-bar{background:#dce4ee}
        progress::-webkit-progress-value{background:var(--blue)}
        progress::-moz-progress-bar{background:var(--blue)}
        .step,.thanks{background:#fff;border:1px solid var(--line);border-radius:16px;padding:clamp(20px,4vw,34px);margin-top:24px;box-shadow:0 4px 20px #122f5107}
        .eyebrow{font-size:11px;letter-spacing:.13em;font-weight:700;color:#66758a;margin:0 0 9px}
        h2{font-size:27px}
        .description{font-size:15px;color:var(--muted);margin:10px 0 28px}
        .question{border:0;padding:0;margin:0 0 26px;min-width:0}
        .question legend{font-weight:650;font-size:15px;line-height:1.5;padding:0;margin-bottom:10px}
        .hint{font-size:13px;color:var(--muted);margin:-4px 0 12px}
        .options{display:grid;gap:8px}
        .choice{display:flex;align-items:center;gap:11px;padding:10px 13px;border:1px solid var(--line);border-radius:9px;cursor:pointer;font-size:14px;min-height:44px;line-height:1.4}
        .choice:hover{border-color:#8198b1}
        .choice:has(input:checked){background:#edf4fb;border-color:var(--blue);color:var(--navy)}
        input[type=radio],input[type=checkbox]{width:18px;height:18px;flex:0 0 18px;margin:0;accent-color:var(--blue)}
        .scale{grid-template-columns:repeat(11,minmax(0,1fr));gap:5px}
        .scale .choice{position:relative;justify-content:center;padding:0;min-width:0}
        .scale input{position:absolute;opacity:0;width:100%;height:100%;cursor:pointer}
        .scale .choice:focus-within{outline:3px solid #669bcd;outline-offset:2px}
        .scale .choice:has(input:checked){background:var(--blue);color:white}
        textarea{width:100%;border:1px solid var(--line);border-radius:9px;padding:12px;font:inherit;font-size:14px;min-height:96px;resize:vertical;color:var(--navy)}
        textarea::placeholder{color:#78869a}
        button{font:inherit;font-weight:650;border:1px solid transparent;border-radius:9px;min-height:46px;padding:10px 18px;cursor:pointer}
        button:disabled{opacity:.6;cursor:wait}
        .nav{display:flex;gap:10px;margin-top:28px}
        .next{background:var(--blue);color:white;flex:1;display:flex;justify-content:center;align-items:center;gap:12px}
        .next:hover{background:#082f59}
        .back{background:white;border-color:var(--line);color:var(--navy)}
        :focus-visible{outline:3px solid #669bcd;outline-offset:3px}
        footer{color:var(--muted);font-size:12px;text-align:center;margin:24px 0 0}
        footer a{color:var(--blue)}
        .status{padding:12px;background:#fff3e4;border:1px solid #e3bf8c;border-radius:8px;color:#6b4316;margin-top:16px;font-size:14px}
        .thanks{text-align:center;padding:42px 26px}
        .thanks p{color:var(--muted);max-width:480px;margin:16px auto}
        .checkmark{border:1px solid #b3d8c1;background:#e8f5ec;color:#16713c;border-radius:50%;width:58px;height:58px;display:grid;place-items:center;margin:0 auto 20px;font-size:28px}
        @media(max-width:520px){header{padding:28px 20px}main{padding:24px 14px 36px}.scale{grid-template-columns:repeat(6,minmax(0,1fr))}.step{border-radius:12px}h2{font-size:24px}}
    </style>
</head>
<body>
<header>
    <img src="{{ asset('images/email/numonix-logo-light.png') }}" alt="NumoniX &mdash; Harmony in Motion">
    <h1>Founding Member Feedback</h1>
    <p>You are among the first to experience Functional Numeric Harmony. We would value your honest thoughts, whatever your experience has been.</p>
    <p class="meta">Approximately 5&ndash;8 minutes &middot; All questions optional &middot; No effect on membership eligibility</p>
</header>

<main>
    <div id="progress-area">
        <div class="progress-row">
            <span>Your progress</span>
            <span id="step-text" aria-live="polite">{{ $alreadySubmitted ? 'Complete' : 'Section 1 of 6' }}</span>
        </div>
        <progress id="progress" aria-label="Questionnaire progress" max="6" value="{{ $alreadySubmitted ? 6 : 0 }}"></progress>
    </div>

    <form id="feedback" novalidate @if($alreadySubmitted) hidden @endif>
        <section class="step" data-step="1">
            <p class="eyebrow">SECTION 01 / 06</p>
            <h2 tabindex="-1">A little about you</h2>
            <p class="description">Help us understand your musical background.</p>

            <fieldset class="question" id="field-role">
                <legend>Which best describes your musical background?</legend>
                <div class="options">
                    <label class="choice"><input type="radio" name="role" value="performer"><span>Musician / performer</span></label>
                    <label class="choice"><input type="radio" name="role" value="producer"><span>Music producer / beatmaker</span></label>
                    <label class="choice"><input type="radio" name="role" value="composer"><span>Composer / songwriter</span></label>
                    <label class="choice"><input type="radio" name="role" value="teacher"><span>Music educator</span></label>
                    <label class="choice"><input type="radio" name="role" value="student"><span>Music student</span></label>
                    <label class="choice"><input type="radio" name="role" value="hobbyist"><span>Enthusiast / hobbyist</span></label>
                    <label class="choice"><input type="radio" name="role" value="beginner"><span>New to music</span></label>
                    <label class="choice"><input type="radio" name="role" value="other"><span>Other</span></label>
                </div>
            </fieldset>

            <fieldset class="question" id="field-experience">
                <legend>How long have you been learning or practising music?</legend>
                <div class="options">
                    <label class="choice"><input type="radio" name="experience" value="none"><span>Not yet started</span></label>
                    <label class="choice"><input type="radio" name="experience" value="lt1"><span>Less than 1 year</span></label>
                    <label class="choice"><input type="radio" name="experience" value="1to2"><span>1&ndash;2 years</span></label>
                    <label class="choice"><input type="radio" name="experience" value="3to6"><span>3&ndash;6 years</span></label>
                    <label class="choice"><input type="radio" name="experience" value="7to14"><span>7&ndash;14 years</span></label>
                    <label class="choice"><input type="radio" name="experience" value="15plus"><span>15 years or more</span></label>
                </div>
            </fieldset>

            <fieldset class="question" id="field-theory">
                <legend>Before using NumoniX, how much traditional music theory had you studied?</legend>
                <div class="options">
                    <label class="choice"><input type="radio" name="theory" value="extensive"><span>Extensively</span></label>
                    <label class="choice"><input type="radio" name="theory" value="moderate"><span>Some, beyond the basics</span></label>
                    <label class="choice"><input type="radio" name="theory" value="basic"><span>Only the basics</span></label>
                    <label class="choice"><input type="radio" name="theory" value="none"><span>None</span></label>
                </div>
            </fieldset>

            <div class="nav">
                <button type="button" class="next" data-next>Continue <span aria-hidden="true">&rarr;</span></button>
            </div>
        </section>

        <section class="step" data-step="2" hidden>
            <p class="eyebrow">SECTION 02 / 06</p>
            <h2 tabindex="-1">The learning experience</h2>
            <p class="description">Tell us how you found Functional Numeric Harmony (FNH), whether the experience was positive, negative or somewhere in between.</p>

            <fieldset class="question" id="field-overall">
                <legend>Overall, how would you rate your NumoniX experience?</legend>
                <div class="options">
                    <label class="choice"><input type="radio" name="overall" value="1"><span>Very poor</span></label>
                    <label class="choice"><input type="radio" name="overall" value="2"><span>Poor</span></label>
                    <label class="choice"><input type="radio" name="overall" value="3"><span>Fair</span></label>
                    <label class="choice"><input type="radio" name="overall" value="4"><span>Good</span></label>
                    <label class="choice"><input type="radio" name="overall" value="5"><span>Excellent</span></label>
                    <label class="choice"><input type="radio" name="overall" value="na"><span>I haven&rsquo;t used it enough to say</span></label>
                </div>
            </fieldset>

            <fieldset class="question" id="field-clarity">
                <legend>How clear were the lessons you worked through?</legend>
                <div class="options">
                    <label class="choice"><input type="radio" name="clarity" value="1"><span>Very unclear</span></label>
                    <label class="choice"><input type="radio" name="clarity" value="2"><span>Somewhat unclear</span></label>
                    <label class="choice"><input type="radio" name="clarity" value="3"><span>Neither clear nor unclear</span></label>
                    <label class="choice"><input type="radio" name="clarity" value="4"><span>Somewhat clear</span></label>
                    <label class="choice"><input type="radio" name="clarity" value="5"><span>Very clear</span></label>
                    <label class="choice"><input type="radio" name="clarity" value="na"><span>I haven&rsquo;t used the lessons</span></label>
                </div>
            </fieldset>

            <fieldset class="question" id="field-click">
                <legend>Did you experience a moment when FNH started to make sense?</legend>
                <div class="options">
                    <label class="choice"><input type="radio" name="click" value="distinct"><span>Yes, a distinct moment</span></label>
                    <label class="choice"><input type="radio" name="click" value="gradual"><span>Yes, gradually</span></label>
                    <label class="choice"><input type="radio" name="click" value="no"><span>Not yet</span></label>
                    <label class="choice"><input type="radio" name="click" value="unsure"><span>Not sure</span></label>
                    <label class="choice"><input type="radio" name="click" value="unused"><span>I haven&rsquo;t explored FNH enough</span></label>
                </div>
            </fieldset>

            <fieldset class="question" id="field-click_detail" data-when="click:distinct,gradual" hidden>
                <legend>What were you learning or doing when it clicked?</legend>
                <p class="hint" id="hint-click_detail">If you remember, describe the concept or lesson and what you realised.</p>
                <textarea name="click_detail" aria-label="What were you learning or doing when it clicked?" rows="3" maxlength="3000" placeholder="Share your thoughts&hellip;"></textarea>
            </fieldset>

            <fieldset class="question" id="field-comparison">
                <legend>Compared with traditional music theory, how easy was FNH to understand?</legend>
                <div class="options">
                    <label class="choice"><input type="radio" name="comparison" value="much_easier"><span>Much easier</span></label>
                    <label class="choice"><input type="radio" name="comparison" value="easier"><span>Somewhat easier</span></label>
                    <label class="choice"><input type="radio" name="comparison" value="same"><span>About the same</span></label>
                    <label class="choice"><input type="radio" name="comparison" value="harder"><span>Somewhat more difficult</span></label>
                    <label class="choice"><input type="radio" name="comparison" value="much_harder"><span>Much more difficult</span></label>
                    <label class="choice"><input type="radio" name="comparison" value="na"><span>Unable to compare</span></label>
                </div>
            </fieldset>

            <fieldset class="question" id="field-learning">
                <legend>In your own words, what, if anything, has FNH taught you about harmony?</legend>
                <p class="hint" id="hint-learning">There are no right or wrong answers.</p>
                <textarea name="learning" aria-label="In your own words, what, if anything, has FNH taught you about harmony?" rows="3" maxlength="3000" placeholder="Share your thoughts&hellip;"></textarea>
            </fieldset>

            <div class="nav">
                <button type="button" class="back" data-back>Back</button>
                <button type="button" class="next" data-next>Continue <span aria-hidden="true">&rarr;</span></button>
            </div>
        </section>

        <section class="step" data-step="3" hidden>
            <p class="eyebrow">SECTION 03 / 06</p>
            <h2 tabindex="-1">Applying what you learned</h2>
            <p class="description">We want to understand how you used NumoniX and whether it made a difference to your musical understanding.</p>

            <fieldset class="question" id="field-usage">
                <legend>How often have you used NumoniX during your Founder access?</legend>
                <div class="options">
                    <label class="choice"><input type="radio" name="usage" value="daily"><span>Daily or almost daily</span></label>
                    <label class="choice"><input type="radio" name="usage" value="several"><span>Several times a week</span></label>
                    <label class="choice"><input type="radio" name="usage" value="weekly"><span>About once a week</span></label>
                    <label class="choice"><input type="radio" name="usage" value="few"><span>A few times in total</span></label>
                    <label class="choice"><input type="radio" name="usage" value="never"><span>Not yet</span></label>
                </div>
            </fieldset>

            <fieldset class="question" id="field-modules">
                <legend>Which parts of NumoniX have you used?</legend>
                <p class="hint" id="hint-modules">Select all that apply. Leave blank if you haven&rsquo;t used any.</p>
                <div class="options">
                    <label class="choice"><input type="checkbox" name="modules" value="lessons"><span>Lessons</span></label>
                    <label class="choice"><input type="checkbox" name="modules" value="quizzes"><span>Quizzes</span></label>
                    <label class="choice"><input type="checkbox" name="modules" value="core"><span>Core Theory</span></label>
                    <label class="choice"><input type="checkbox" name="modules" value="ear"><span>Functional Ear Training</span></label>
                    <label class="choice"><input type="checkbox" name="modules" value="cases"><span>Case Studies</span></label>
                    <label class="choice"><input type="checkbox" name="modules" value="builder"><span>Harmonic Builder</span></label>
                    <label class="choice"><input type="checkbox" name="modules" value="insights"><span>Advanced Insights</span></label>
                    <label class="choice"><input type="checkbox" name="modules" value="architecture"><span>FNH Architecture</span></label>
                </div>
            </fieldset>

            <fieldset class="question" id="field-application">
                <legend>Have you applied FNH to your own playing, writing or music-making?</legend>
                <div class="options">
                    <label class="choice"><input type="radio" name="application" value="regular"><span>Yes, regularly</span></label>
                    <label class="choice"><input type="radio" name="application" value="some"><span>Yes, a few times</span></label>
                    <label class="choice"><input type="radio" name="application" value="tried"><span>I tried, but found it difficult</span></label>
                    <label class="choice"><input type="radio" name="application" value="not_yet"><span>Not yet</span></label>
                    <label class="choice"><input type="radio" name="application" value="na"><span>Not applicable to me</span></label>
                </div>
            </fieldset>

            <fieldset class="question" id="field-listening">
                <legend>To what extent, if at all, has FNH changed how you listen to music?</legend>
                <div class="options">
                    <label class="choice"><input type="radio" name="listening" value="1"><span>Not at all</span></label>
                    <label class="choice"><input type="radio" name="listening" value="2"><span>Slightly</span></label>
                    <label class="choice"><input type="radio" name="listening" value="3"><span>Moderately</span></label>
                    <label class="choice"><input type="radio" name="listening" value="4"><span>Considerably</span></label>
                    <label class="choice"><input type="radio" name="listening" value="5"><span>A great deal</span></label>
                    <label class="choice"><input type="radio" name="listening" value="na"><span>Too early to say</span></label>
                </div>
            </fieldset>

            <fieldset class="question" id="field-quiz_use" data-when="modules:quizzes" hidden>
                <legend>How useful were the quizzes in reinforcing what you learned?</legend>
                <div class="options">
                    <label class="choice"><input type="radio" name="quiz_use" value="1"><span>Not at all useful</span></label>
                    <label class="choice"><input type="radio" name="quiz_use" value="2"><span>Slightly useful</span></label>
                    <label class="choice"><input type="radio" name="quiz_use" value="3"><span>Moderately useful</span></label>
                    <label class="choice"><input type="radio" name="quiz_use" value="4"><span>Very useful</span></label>
                    <label class="choice"><input type="radio" name="quiz_use" value="5"><span>Extremely useful</span></label>
                </div>
            </fieldset>

            <fieldset class="question" id="field-case_use" data-when="modules:cases" hidden>
                <legend>How useful were the case studies in helping you recognise FNH in real music?</legend>
                <div class="options">
                    <label class="choice"><input type="radio" name="case_use" value="1"><span>Not at all useful</span></label>
                    <label class="choice"><input type="radio" name="case_use" value="2"><span>Slightly useful</span></label>
                    <label class="choice"><input type="radio" name="case_use" value="3"><span>Moderately useful</span></label>
                    <label class="choice"><input type="radio" name="case_use" value="4"><span>Very useful</span></label>
                    <label class="choice"><input type="radio" name="case_use" value="5"><span>Extremely useful</span></label>
                </div>
            </fieldset>

            <div class="nav">
                <button type="button" class="back" data-back>Back</button>
                <button type="button" class="next" data-next>Continue <span aria-hidden="true">&rarr;</span></button>
            </div>
        </section>

        <section class="step" data-step="4" hidden>
            <p class="eyebrow">SECTION 04 / 06</p>
            <h2 tabindex="-1">Content and features</h2>
            <p class="description">Tell us what worked and where we could improve the learning experience.</p>

            <fieldset class="question" id="field-most_valuable">
                <legend>Which part of NumoniX was most valuable to you, and why?</legend>
                <p class="hint" id="hint-most_valuable">You can also tell us if none of the modules met your needs.</p>
                <textarea name="most_valuable" aria-label="Which part of NumoniX was most valuable to you, and why?" rows="3" maxlength="3000" placeholder="Share your thoughts&hellip;"></textarea>
            </fieldset>

            <fieldset class="question" id="field-difficulty">
                <legend>Which lesson, concept or feature, if any, did you find difficult or unclear?</legend>
                <p class="hint" id="hint-difficulty">A lesson number, example or explanation would be especially helpful.</p>
                <textarea name="difficulty" aria-label="Which lesson, concept or feature, if any, did you find difficult or unclear?" rows="3" maxlength="3000" placeholder="Share your thoughts&hellip;"></textarea>
            </fieldset>

            <fieldset class="question" id="field-navigation">
                <legend>How easy was it to find your way around the app?</legend>
                <div class="options">
                    <label class="choice"><input type="radio" name="navigation" value="1"><span>Very difficult</span></label>
                    <label class="choice"><input type="radio" name="navigation" value="2"><span>Somewhat difficult</span></label>
                    <label class="choice"><input type="radio" name="navigation" value="3"><span>Neither easy nor difficult</span></label>
                    <label class="choice"><input type="radio" name="navigation" value="4"><span>Somewhat easy</span></label>
                    <label class="choice"><input type="radio" name="navigation" value="5"><span>Very easy</span></label>
                    <label class="choice"><input type="radio" name="navigation" value="na"><span>I haven&rsquo;t used it enough to say</span></label>
                </div>
            </fieldset>

            <fieldset class="question" id="field-bugs">
                <legend>Did you encounter any technical issues?</legend>
                <div class="options">
                    <label class="choice"><input type="radio" name="bugs" value="none"><span>No</span></label>
                    <label class="choice"><input type="radio" name="bugs" value="minor"><span>Yes, minor issues</span></label>
                    <label class="choice"><input type="radio" name="bugs" value="major"><span>Yes, issues that interrupted or prevented use</span></label>
                    <label class="choice"><input type="radio" name="bugs" value="na"><span>I haven&rsquo;t used it enough to say</span></label>
                </div>
            </fieldset>

            <fieldset class="question" id="field-bug_details" data-when="bugs:minor,major" hidden>
                <legend>Please describe the issue, including your device if possible.</legend>
                <textarea name="bug_details" aria-label="Please describe the issue, including your device if possible." rows="3" maxlength="3000" placeholder="Share your thoughts&hellip;"></textarea>
            </fieldset>

            <div class="nav">
                <button type="button" class="back" data-back>Back</button>
                <button type="button" class="next" data-next>Continue <span aria-hidden="true">&rarr;</span></button>
            </div>
        </section>

        <section class="step" data-step="5" hidden>
            <p class="eyebrow">SECTION 05 / 06</p>
            <h2 tabindex="-1">Value and membership</h2>
            <p class="description">Help us understand whether NumoniX is valuable enough to become part of your musical development.</p>

            <fieldset class="question" id="field-value">
                <legend>How would you rate the value NumoniX has provided to your musical development?</legend>
                <div class="options">
                    <label class="choice"><input type="radio" name="value" value="1"><span>Very low</span></label>
                    <label class="choice"><input type="radio" name="value" value="2"><span>Low</span></label>
                    <label class="choice"><input type="radio" name="value" value="3"><span>Moderate</span></label>
                    <label class="choice"><input type="radio" name="value" value="4"><span>High</span></label>
                    <label class="choice"><input type="radio" name="value" value="5"><span>Very high</span></label>
                    <label class="choice"><input type="radio" name="value" value="na"><span>Too early to say</span></label>
                </div>
            </fieldset>

            <fieldset class="question" id="field-recommend">
                <legend>How likely are you to recommend NumoniX to someone interested in music?</legend>
                <p class="hint" id="hint-recommend">0 = not at all likely &middot; 10 = extremely likely</p>
                <div class="options scale">
                    <label class="choice"><input type="radio" name="recommend" value="0"><span>0</span></label>
                    <label class="choice"><input type="radio" name="recommend" value="1"><span>1</span></label>
                    <label class="choice"><input type="radio" name="recommend" value="2"><span>2</span></label>
                    <label class="choice"><input type="radio" name="recommend" value="3"><span>3</span></label>
                    <label class="choice"><input type="radio" name="recommend" value="4"><span>4</span></label>
                    <label class="choice"><input type="radio" name="recommend" value="5"><span>5</span></label>
                    <label class="choice"><input type="radio" name="recommend" value="6"><span>6</span></label>
                    <label class="choice"><input type="radio" name="recommend" value="7"><span>7</span></label>
                    <label class="choice"><input type="radio" name="recommend" value="8"><span>8</span></label>
                    <label class="choice"><input type="radio" name="recommend" value="9"><span>9</span></label>
                    <label class="choice"><input type="radio" name="recommend" value="10"><span>10</span></label>
                </div>
            </fieldset>

            <fieldset class="question" id="field-disappointment">
                <legend>How would you feel if you could no longer use NumoniX?</legend>
                <div class="options">
                    <label class="choice"><input type="radio" name="disappointment" value="very"><span>Very disappointed</span></label>
                    <label class="choice"><input type="radio" name="disappointment" value="somewhat"><span>Somewhat disappointed</span></label>
                    <label class="choice"><input type="radio" name="disappointment" value="not"><span>Not disappointed</span></label>
                    <label class="choice"><input type="radio" name="disappointment" value="unused"><span>I don&rsquo;t currently use it</span></label>
                </div>
            </fieldset>

            <fieldset class="question" id="field-subscription">
                <legend>How likely are you to continue with paid Founder membership at &pound;25 per month?</legend>
                <div class="options">
                    <label class="choice"><input type="radio" name="subscription" value="already"><span>I have already subscribed</span></label>
                    <label class="choice"><input type="radio" name="subscription" value="very_likely"><span>Very likely</span></label>
                    <label class="choice"><input type="radio" name="subscription" value="somewhat_likely"><span>Somewhat likely</span></label>
                    <label class="choice"><input type="radio" name="subscription" value="unsure"><span>Unsure</span></label>
                    <label class="choice"><input type="radio" name="subscription" value="unlikely"><span>Somewhat unlikely</span></label>
                    <label class="choice"><input type="radio" name="subscription" value="very_unlikely"><span>Very unlikely</span></label>
                </div>
            </fieldset>

            <fieldset class="question" id="field-decision">
                <legend>What is the main factor influencing your membership decision?</legend>
                <div class="options">
                    <label class="choice"><input type="radio" name="decision" value="learning"><span>Learning value / progress</span></label>
                    <label class="choice"><input type="radio" name="decision" value="features"><span>Content and features</span></label>
                    <label class="choice"><input type="radio" name="decision" value="price"><span>Price / affordability</span></label>
                    <label class="choice"><input type="radio" name="decision" value="time"><span>Time to use it</span></label>
                    <label class="choice"><input type="radio" name="decision" value="fit"><span>Fit with my musical goals</span></label>
                    <label class="choice"><input type="radio" name="decision" value="difficulty"><span>Difficulty understanding or using it</span></label>
                    <label class="choice"><input type="radio" name="decision" value="technical"><span>Technical issues</span></label>
                    <label class="choice"><input type="radio" name="decision" value="other"><span>Other</span></label>
                </div>
            </fieldset>

            <div class="nav">
                <button type="button" class="back" data-back>Back</button>
                <button type="button" class="next" data-next>Continue <span aria-hidden="true">&rarr;</span></button>
            </div>
        </section>

        <section class="step" data-step="6" hidden>
            <p class="eyebrow">SECTION 06 / 06</p>
            <h2 tabindex="-1">Your honest thoughts</h2>
            <p class="description">Your feedback will help inform the future of NumoniX. Thank you for taking the time to share it.</p>

            <fieldset class="question" id="field-improvement">
                <legend>What is the single most important thing you would improve, add or change?</legend>
                <p class="hint" id="hint-improvement">You are welcome to share any other thoughts here too.</p>
                <textarea name="improvement" aria-label="What is the single most important thing you would improve, add or change?" rows="3" maxlength="3000" placeholder="Share your thoughts&hellip;"></textarea>
            </fieldset>

            <fieldset class="question" id="field-consent">
                <legend>May we use excerpts from your feedback in NumoniX marketing?</legend>
                <p class="hint" id="hint-consent">Optional. Leaving this unanswered means we will not use your feedback in marketing. Your choice does not affect your membership.</p>
                <div class="options">
                    <label class="choice"><input type="radio" name="consent" value="anonymous"><span>Yes, anonymously</span></label>
                    <label class="choice"><input type="radio" name="consent" value="named"><span>Yes, with my first name and musical role</span></label>
                    <label class="choice"><input type="radio" name="consent" value="no"><span>No, keep my feedback private</span></label>
                </div>
            </fieldset>

            <div class="nav">
                <button type="button" class="back" data-back>Back</button>
                <button type="submit" class="next">Submit feedback <span aria-hidden="true">&rarr;</span></button>
            </div>
        </section>

        <p id="error" role="alert" class="status" hidden></p>
    </form>

    <section class="thanks" id="thanks" @if(!$alreadySubmitted) hidden @endif>
        <div class="checkmark" aria-hidden="true">&#10003;</div>
        <h2 tabindex="-1" id="thanks-title">Thank you for sharing your feedback.</h2>
        <p id="thanks-copy">As one of the first people to experience NumoniX, your insights are particularly valuable to us. Your feedback will help inform the continued development and improvement of NumoniX.</p>
        <p>Thank you for being part of its journey.</p>
        <p><strong>NumoniX</strong><br><em>Harmony in Motion</em></p>
    </section>

    <footer>
        <a href="mailto:support@numonix.app">support@numonix.app</a> &middot; <a href="https://numonix.app/privacy-policy/" id="privacy-link" target="_blank" rel="noopener">Privacy Policy</a><br>
        &copy; {{ date('Y') }} Novavec Ltd. All rights reserved.
    </footer>
</main>

<script>
const SUBMISSION_ENDPOINT = @json($submissionEndpoint);
const form = document.querySelector('#feedback');
const steps = [...form.querySelectorAll('.step')];
let current = 0;
const error = document.querySelector('#error');
const progress = document.querySelector('#progress');
const stepText = document.querySelector('#step-text');

function conditional() {
    const data = new FormData(form);
    form.querySelectorAll('[data-when]').forEach(field => {
        const [key, raw] = field.dataset.when.split(':');
        const allowed = raw.split(',');
        const show = data.getAll(key).some(v => allowed.includes(v));
        field.hidden = !show;
        field.disabled = !show;
    });
}

function showStep(n) {
    current = n;
    steps.forEach((s, i) => s.hidden = i !== n);
    progress.value = n;
    stepText.textContent = `Section ${n + 1} of ${steps.length}`;
    error.hidden = true;
    steps[n].querySelector('h2').focus({preventScroll: true});
    document.querySelector('#progress-area').scrollIntoView({behavior: 'smooth'});
}

form.addEventListener('change', conditional);
form.querySelectorAll('[data-next]').forEach(b => b.addEventListener('click', () => showStep(current + 1)));
form.querySelectorAll('[data-back]').forEach(b => b.addEventListener('click', () => showStep(current - 1)));

function payload() {
    const data = new FormData(form);
    const result = {};
    for (const [k, v] of data) {
        if (k === 'modules') {
            (result[k] ??= []).push(v);
        } else if (v.trim() !== '') {
            result[k] = v.trim();
        }
    }
    result.modules ??= [];
    result.consent ??= 'no';
    return result;
}

form.addEventListener('submit', async e => {
    e.preventDefault();
    conditional();
    const data = payload();
    const submit = form.querySelector('[type=submit]');
    error.hidden = true;

    if (!SUBMISSION_ENDPOINT) {
        error.textContent = 'Feedback submission is currently unavailable. Please try again later.';
        error.hidden = false;
        error.scrollIntoView({block: 'center'});
        return;
    }

    if (!Object.entries(data).some(([k, v]) => k !== 'consent' && (Array.isArray(v) ? v.length : !!v))) {
        error.textContent = 'Please answer at least one feedback question before submitting.';
        error.hidden = false;
        error.scrollIntoView({block: 'center'});
        return;
    }

    submit.disabled = true;
    try {
        const headers = {'Content-Type': 'application/json', 'Accept': 'application/json'};
        const csrf = document.querySelector('meta[name=csrf-token]')?.content;
        if (csrf) headers['X-CSRF-TOKEN'] = csrf;

        const response = await fetch(SUBMISSION_ENDPOINT, {
            method: 'POST',
            headers,
            credentials: 'same-origin',
            body: JSON.stringify(data)
        });

        if (!response.ok) {
            let serverMsg = 'We could not submit your feedback. Your answers are still here; please try again.';
            try {
                const body = await response.json();
                if (body && body.message) serverMsg = body.message;
            } catch (_) {}
            throw new Error(serverMsg);
        }

        form.hidden = true;
        document.querySelector('#thanks').hidden = false;
        progress.value = 6;
        stepText.textContent = 'Complete';
        document.querySelector('#thanks-title').focus({preventScroll: true});
        document.querySelector('#thanks').scrollIntoView({behavior: 'smooth', block: 'start'});
    } catch (err) {
        error.textContent = err.message || 'We could not submit your feedback. Your answers are still here; please try again.';
        error.hidden = false;
        error.scrollIntoView({block: 'center'});
    } finally {
        submit.disabled = false;
    }
});

conditional();
</script>
</body>
</html>
