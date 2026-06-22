<?php

namespace Database\Seeders;

use App\Models\EarTrainingLevel;
use App\Models\EarTrainingQuiz;
use App\Models\EarTrainingQuestion;
use App\Models\EarTrainingQuizAttempt;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class EarTrainingSeeder extends Seeder
{
    /**
     * Sample audio URLs that rotate across questions.
     */
    private const AUDIO_URLS = [
        'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-1.mp3',
        'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-2.mp3',
        'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-3.mp3',
        'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-4.mp3',
        'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-5.mp3',
    ];

    /**
     * Disable foreign key checks (works in both MySQL and SQLite).
     */
    private function disableForeignKeyChecks(): void
    {
        $driver = DB::connection()->getDriverName();
        if ($driver === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = OFF');
        } else {
            DB::statement('SET FOREIGN_KEY_CHECKS=0');
        }
    }

    /**
     * Re-enable foreign key checks.
     */
    private function enableForeignKeyChecks(): void
    {
        $driver = DB::connection()->getDriverName();
        if ($driver === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = ON');
        } else {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }

    public function run(): void
    {
        $this->disableForeignKeyChecks();
        EarTrainingQuizAttempt::truncate();
        EarTrainingQuestion::truncate();
        EarTrainingQuiz::truncate();
        EarTrainingLevel::truncate();
        $this->enableForeignKeyChecks();

        $this->seedBeginnerLevel();
        $this->seedIntermediateLevel();
        $this->seedAdvanceLevel();
    }

    // =========================================================================
    // BEGINNER LEVEL — 3 quizzes × 10 questions
    // =========================================================================

    private function seedBeginnerLevel(): void
    {
        $level = EarTrainingLevel::create([
            'level'                   => 'beginner',
            'short_description'       => 'Core chord movements for beginners',
            'description'             => 'Recognise core movements. T-S-T, T-D-T, S-T-S. Short progressions. Limited chords. Great for starting out or refreshing basics.',
            'completion_title'        => 'Level complete',
            'completion_description'  => 'You have worked through every exercise at this stage. Your ear is building its vocabulary of functional motion — T, S, and D are becoming sounds you recognise, not just labels you read.|This kind of hearing deepens with repetition. Come back and run these exercises again — each pass strengthens the instinct.',
            'motivational_quote'      => 'Accuracy measures answers. Awareness measures growth. Both matter — one you can track, the other you will feel.',
            'is_premium'              => false,
            'is_guest_accessible'     => true,
            'status'                  => 'published',
        ]);

        // Quiz 1: T and S only
        $this->createQuizWithQuestions($level, 1, 'T and S Only', 'Two-function movements. Hear the contrast between home and departure.', [
            ['question' => 'Which flow do you hear?', 'options' => ['T → S → T', 'T → D → T', 'S → T → S', 'D → T → D'], 'correct' => 0],
            ['question' => 'Identify the movement pattern:', 'options' => ['T → S → T', 'S → T → S', 'D → T → D', 'T → D → T'], 'correct' => 0],
            ['question' => 'Which progression stays within T and S?', 'options' => ['T → D → T', 'T → S → T', 'S → D → S', 'D → S → D'], 'correct' => 1],
            ['question' => 'Hear the two-function movement:', 'options' => ['S → D', 'T → D', 'T → S', 'D → T'], 'correct' => 2],
            ['question' => 'Which pattern avoids D entirely?', 'options' => ['T → D → T', 'S → D → S', 'T → S → T', 'D → S → D'], 'correct' => 2],
            ['question' => 'Identify the T-S relationship:', 'options' => ['Tension to home', 'Home to departure', 'Departure to tension', 'Home to tension'], 'correct' => 1],
            ['question' => 'Which movement feels like leaving home?', 'options' => ['D → T', 'S → T', 'T → S', 'T → D'], 'correct' => 2],
            ['question' => 'Hear the return to T:', 'options' => ['D → S', 'T → S', 'S → T', 'S → D'], 'correct' => 2],
            ['question' => 'Which pair belongs to the T-S family?', 'options' => ['All three', 'T and D only', 'S and D only', 'T and S only'], 'correct' => 3],
            ['question' => 'T → S → T is an example of:', 'options' => ['An unresolved phrase', 'A dominant extension', 'A modulation', 'A complete cycle'], 'correct' => 3],
        ]);

        // Quiz 2: T, S and D
        $this->createQuizWithQuestions($level, 2, 'T, S and D', 'Three-function movements. Hear the contrast between home, departure and tension.', [
            ['question' => 'Which flow do you hear?', 'options' => ['S → T → D → S', 'T → D → S → T', 'D → S → T → D', 'T → S → D → T'], 'correct' => 3],
            ['question' => 'Identify the full functional cycle:', 'options' => ['T → D → S → T', 'S → T → D → S', 'D → T → S → D', 'T → S → D → T'], 'correct' => 3],
            ['question' => 'Which function creates tension?', 'options' => ['Tonic (T)', 'Subdominant (S)', 'Dominant (D)', 'All of the above'], 'correct' => 2],
            ['question' => 'Hear the D → T resolution:', 'options' => ['Home to departure', 'Departure to tension', 'Home to tension', 'Tension to home'], 'correct' => 3],
            ['question' => 'Which progression uses all three functions?', 'options' => ['T → S → T', 'S → T → S', 'D → T → D', 'T → S → D → T'], 'correct' => 3],
            ['question' => 'S bridges which two functions?', 'options' => ['T and S', 'S and D', 'D and T', 'T and D'], 'correct' => 3],
            ['question' => 'Identify the role of D:', 'options' => ['Provides stability', 'Bridges two functions', 'Anchors the key', 'Creates tension needing resolution'], 'correct' => 3],
            ['question' => 'Which movement resolves tension?', 'options' => ['T → S', 'S → D', 'T → D', 'D → T'], 'correct' => 3],
            ['question' => 'The primary cycle is:', 'options' => ['T → D → S → T', 'S → T → D → S', 'D → T → S → D', 'T → S → D → T'], 'correct' => 3],
            ['question' => 'Which function feels stable and at rest?', 'options' => ['Subdominant (S)', 'Dominant (D)', 'None of the above', 'Tonic (T)'], 'correct' => 3],
        ]);

        // Quiz 3: Four-Step Chains
        $this->createQuizWithQuestions($level, 3, 'Four-Step Chains', 'Extended four-step progressions. Hear the full T → S → D → T arc.', [
            ['question' => 'Which extended flow do you hear?', 'options' => ['S → T → D → T', 'T → D → S → T', 'D → S → T → D', 'T → S → D → T'], 'correct' => 3],
            ['question' => 'Identify the four-beat pattern:', 'options' => ['T — D — S — T', 'S — T — D — S', 'D — T — S — D', 'T — S — D — T'], 'correct' => 3],
            ['question' => 'Where does the tension peak in T → S → D → T?', 'options' => ['On T', 'On S', 'Between S and D', 'On D'], 'correct' => 3],
            ['question' => 'Hear the complete arc:', 'options' => ['Motion → Rest → Tension → Rest', 'Tension → Motion → Rest → Motion', 'Rest → Tension → Motion → Rest', 'Rest → Motion → Tension → Rest'], 'correct' => 3],
            ['question' => 'Which step initiates the cycle?', 'options' => ['S (Subdominant)', 'D (Dominant)', 'All equally', 'T (Tonic)'], 'correct' => 3],
            ['question' => 'The resolution in T → S → D → T happens at:', 'options' => ['The D', 'The S', 'The first T', 'The final T'], 'correct' => 3],
            ['question' => 'Which function follows S in the standard cycle?', 'options' => ['T (Tonic)', 'S (Subdominant)', 'None', 'D (Dominant)'], 'correct' => 3],
            ['question' => 'Hear the four-step cadence:', 'options' => ['T → D → S → T', 'S → T → S → D', 'D → S → D → T', 'T → S → D → T'], 'correct' => 3],
            ['question' => 'The emotional arc of T → S → D → T is:', 'options' => ['Tense → Home → Away → Home', 'Away → Home → Tense → Home', 'Home → Tense → Away → Home', 'Home → Away → Tense → Home'], 'correct' => 3],
            ['question' => 'Which pattern best describes functional harmony?', 'options' => ['A straight line', 'A random walk', 'A static state', 'A circular journey'], 'correct' => 3],
        ]);
    }

    // =========================================================================
    // INTERMEDIATE LEVEL — 3 quizzes × 10 questions
    // =========================================================================

    private function seedIntermediateLevel(): void
    {
        $level = EarTrainingLevel::create([
            'level'                   => 'intermediate',
            'short_description'       => 'Secondary dominants & borrowed chords',
            'description'             => 'Add secondary dominants and borrowed chords. Focus on voice leading and extended progressions.',
            'completion_title'        => 'Advanced ear training complete',
            'completion_description'  => 'You have navigated through secondary dominants and borrowed chords — the harmonic landscape is expanding.|Your ears are beginning to recognise colour changes within familiar progressions. Each review sharpens that instinct further.',
            'motivational_quote'      => 'The ear that hears colour hears deeper than the ear that hears only notes.',
            'is_premium'              => true,
            'is_guest_accessible'     => null,
            'status'                  => 'published',
        ]);

        // Quiz 1: Secondary Dominants
        $this->createQuizWithQuestions($level, 1, 'Secondary Dominants', 'Hear how secondary dominants add tension before resolution.', [
            ['question' => 'Which secondary dominant do you hear?', 'options' => ['V/IV (D of S)', 'V/ii (D of ii)', 'V/vi (D of vi)', 'V/V (D of D)'], 'correct' => 3],
            ['question' => 'Identify the borrowed chord:', 'options' => ['ii (supertonic)', 'IV (subdominant)', 'vi (submediant)', '♭VII (flat seven)'], 'correct' => 3],
            ['question' => 'Which chord creates a temporary tonicisation?', 'options' => ['Tonic', 'Subdominant', 'Dominant', 'Secondary dominant'], 'correct' => 3],
            ['question' => 'Hear the secondary dominant resolution:', 'options' => ['V → I', 'IV → I', 'ii → V', 'V/V → V'], 'correct' => 3],
            ['question' => 'What does V/V resolve to?', 'options' => ['The tonic (I)', 'The subdominant (IV)', 'The mediant (iii)', 'The dominant (V)'], 'correct' => 3],
            ['question' => 'Identify the chromatic chord:', 'options' => ['I — IV — V — I', 'ii — V — I', 'I — vi — IV — V', '♭VII — ♭VI — V'], 'correct' => 3],
            ['question' => 'Which progression uses a secondary dominant?', 'options' => ['I — IV — V — I', 'I — vi — ii — V', 'I — iii — IV — V', 'I — V/V — V — I'], 'correct' => 3],
            ['question' => 'Hear the altered chord tone:', 'options' => ['Natural seventh (♮7)', 'Flatted third (♭3)', 'Raised fifth (♯5)', 'Raised fourth (♯4)'], 'correct' => 3],
            ['question' => 'A secondary dominant is always:', 'options' => ['A tonic-quality chord', 'A subdominant-quality chord', 'Any chord type', 'A dominant-quality chord'], 'correct' => 3],
            ['question' => 'Which scale degree gets altered in V/V?', 'options' => ['♭7 (flatted seventh)', '♯1 (raised tonic)', '♭3 (flatted third)', '♯4 (raised fourth)'], 'correct' => 3],
        ]);

        // Quiz 2: Borrowed Chords
        $this->createQuizWithQuestions($level, 2, 'Borrowed Chords', 'Recognise chords borrowed from the parallel minor key.', [
            ['question' => 'Which borrowed chord do you hear?', 'options' => ['♭III (flat mediant)', '♭VII (flat leading tone)', 'iv (minor subdominant)', '♭VI (flat submediant)'], 'correct' => 3],
            ['question' => 'Identify the modal mixture:', 'options' => ['II from parallel major', '♯iv from harmonic minor', '♭II from Phrygian', '♭VI from parallel minor'], 'correct' => 3],
            ['question' => 'Which chord is commonly borrowed in pop music?', 'options' => ['♯IV (sharp four)', 'ii° (diminished)', 'vii° (diminished)', '♭VII (flat seven)'], 'correct' => 3],
            ['question' => 'Hear the colour change from modal borrowing:', 'options' => ['Minor → Major shift', 'Dominant → Tonic shift', 'No change', 'Major → Minor shift'], 'correct' => 3],
            ['question' => 'Borrowed chords come from:', 'options' => ['The dominant key', 'The relative minor', 'The chromatic scale', 'The parallel key'], 'correct' => 3],
            ['question' => 'Which progression contains a borrowed chord?', 'options' => ['I — IV — V — I', 'ii — V — I', 'I — vi — ii — V', 'I — ♭VII — IV — I'], 'correct' => 3],
            ['question' => 'Identify the Picardy third:', 'options' => ['A minor tonic in a major key', 'A diminished seventh chord', 'An augmented sixth chord', 'A major tonic in a minor key'], 'correct' => 3],
            ['question' => 'Hear the ♭VII — I resolution:', 'options' => ['Flat seven to dominant', 'Flat seven to subdominant', 'Flat seven to mediant', 'Flat seven to tonic'], 'correct' => 3],
            ['question' => 'Modal interchange borrows from:', 'options' => ['Relative modes', 'Distant keys', 'The chromatic scale', 'Parallel modes'], 'correct' => 3],
            ['question' => 'Which borrowed chord adds the most colour?', 'options' => ['IV (subdominant)', 'V (dominant)', 'I (tonic)', '♭VI (flat submediant)'], 'correct' => 3],
        ]);

        // Quiz 3: Extended Progressions
        $this->createQuizWithQuestions($level, 3, 'Extended Progressions', 'Longer progressions combining secondary dominants and borrowed chords.', [
            ['question' => 'Which extended progression do you hear?', 'options' => ['I — IV — V — I', 'ii — V — I', 'I — vi — IV — V', 'I — V/V — V — ♭VI — IV — I'], 'correct' => 3],
            ['question' => 'Identify the chromatic mediant movement:', 'options' => ['I → IV', 'I → V', 'I → vi', 'I → ♭III'], 'correct' => 3],
            ['question' => 'Hear the deceptive cadence:', 'options' => ['V → I', 'IV → I', 'ii → V', 'V → ♭VI (instead of I)'], 'correct' => 3],
            ['question' => 'Which chord replaces the expected tonic?', 'options' => ['IV (subdominant)', 'ii (supertonic)', 'iii (mediant)', '♭VI (flat submediant)'], 'correct' => 3],
            ['question' => 'The ♭VI — ♭VII — I progression is:', 'options' => ['A jazz standard', 'A baroque form', 'A classical cliché', 'A common rock cadence'], 'correct' => 3],
            ['question' => 'Identify the voice leading in V⁷ → I:', 'options' => ['5 resolves to 1, 3 resolves to 1', 'Root movement by fifth', 'All of the above', '♯4 resolves to 5, ♭7 resolves to 3'], 'correct' => 3],
            ['question' => 'Hear the Neapolitan sixth chord:', 'options' => ['♭VI in root position', 'IV with raised sixth', 'vii° in first inversion', '♭II in first inversion'], 'correct' => 3],
            ['question' => 'An augmented sixth chord contains:', 'options' => ['♭3 and ♮7 resolving inward', '♯1 and ♭5 resolving outward', '♮4 and ♭7 resolving inward', '♯4 and ♭6 resolving outward'], 'correct' => 3],
            ['question' => 'Which progression modulates effectively?', 'options' => ['I — IV — I', 'I — vi — IV — V', 'ii — V — I', 'I → V/V → V → I (new key)'], 'correct' => 3],
            ['question' => 'Hear the full intermediate cadence:', 'options' => ['IV → V → I', 'I → IV → V → IV → I', 'vi → ii → V → I', 'ii⁷ → V⁷ → I (with extensions)'], 'correct' => 3],
        ]);
    }

    // =========================================================================
    // ADVANCE LEVEL — 3 quizzes × 10 questions
    // =========================================================================

    private function seedAdvanceLevel(): void
    {
        $level = EarTrainingLevel::create([
            'level'                   => 'advance',
            'short_description'       => 'Modulations & jazz harmony',
            'description'             => 'Complex modulations, tritone substitutions, and jazz harmony ear training.',
            'completion_title'        => 'Master level complete',
            'completion_description'  => 'You have reached the highest level of functional ear training. Modulations, tritone substitutions, and jazz harmony are now part of your vocabulary.|Continue practising to maintain and deepen your mastery. The best ears never stop listening.',
            'motivational_quote'      => 'Mastery is not a destination. It is a daily practice of listening deeper than yesterday.',
            'is_premium'              => true,
            'is_guest_accessible'     => null,
            'status'                  => 'published',
        ]);

        // Quiz 1: Modulations
        $this->createQuizWithQuestions($level, 1, 'Modulations', 'Hear key changes and identify where the tonal centre shifts.', [
            ['question' => 'Which modulation type do you hear?', 'options' => ['Pivot chord modulation', 'Sequential modulation', 'Common tone modulation', 'Direct modulation'], 'correct' => 3],
            ['question' => 'Identify the new key centre:', 'options' => ['Subdominant (IV)', 'Relative minor (vi)', 'Mediant (iii)', 'Dominant (V)'], 'correct' => 3],
            ['question' => 'Hear the pivot chord:', 'options' => ['A chromatic chord outside both keys', 'The dominant of the new key', 'The tonic of the old key', 'A chord common to both keys'], 'correct' => 3],
            ['question' => 'Which interval is the modulation?', 'options' => ['Down a whole step', 'Up a minor third', 'Down a tritone', 'Up a perfect fifth'], 'correct' => 3],
            ['question' => 'A modulation to the dominant means:', 'options' => ['The new dominant is the old tonic', 'The key stays the same', 'The modulation is chromatic', 'The new tonic is the old dominant'], 'correct' => 3],
            ['question' => 'Hear the abrupt key change:', 'options' => ['Pivot chord modulation', 'Sequential modulation', 'Enharmonic modulation', 'Direct (phrase modulation)'], 'correct' => 3],
            ['question' => 'Which composer is known for remote modulations?', 'options' => ['Radiohead', 'Miles Davis', 'All of the above', 'John Coltrane'], 'correct' => 2],
            ['question' => 'Identify the chromatic mediant modulation:', 'options' => ['C major → G major', 'C major → F major', 'C major → A minor', 'C major → E major'], 'correct' => 3],
            ['question' => 'Hear the return to the original key:', 'options' => ['Coda', 'Development', 'Exposition', 'Retransition'], 'correct' => 3],
            ['question' => 'Enharmonic modulation uses:', 'options' => ['A direct abrupt shift', 'A sequence of fifths', 'A diminished seventh pivot', 'A chord respelled in the new key'], 'correct' => 3],
        ]);

        // Quiz 2: Tritone Substitutions
        $this->createQuizWithQuestions($level, 2, 'Tritone Substitutions', 'Identify tritone substitutions and their distinctive sound.', [
            ['question' => 'Which chord is a tritone substitute for V⁷?', 'options' => ['♯IV⁷ (sharp four-seven)', 'vi⁷ (six-seven)', 'iii⁷ (three-seven)', '♭II⁷ (flat two-seven)'], 'correct' => 3],
            ['question' => 'Hear the tritone substitution:', 'options' => ['V⁷ → I', 'ii⁷ → V⁷', 'I → vi', '♭II⁷ → I'], 'correct' => 3],
            ['question' => 'Tritone substitution shares which interval?', 'options' => ['♭3 (flat third)', '♭7 (flat seventh)', '♭9 (flat ninth)', '♭5 (flat fifth)'], 'correct' => 3],
            ['question' => 'The tritone in V⁷ resolves to:', 'options' => ['5 and 7 (outward to tonic)', '1 and 3 (parallel motion)', '4 and 6 (contrary motion)', '3 and 1 (inward to tonic)'], 'correct' => 3],
            ['question' => 'A tritone sub of G⁷ is:', 'options' => ['C⁷', 'F⁷', 'A⁷', 'D♭⁷'], 'correct' => 3],
            ['question' => 'Hear the chromatic bass movement:', 'options' => ['V⁷ → I', 'ii⁷ → V⁷', 'I → IV', 'II⁷ → ♭II⁷ → I'], 'correct' => 3],
            ['question' => 'Tritone subs create which kind of bass line?', 'options' => ['Diatonic stepwise motion', 'Leap of a fifth', 'Leap of a fourth', 'Chromatic stepwise motion'], 'correct' => 3],
            ['question' => 'Identify the extended substitution:', 'options' => ['V⁷♭9', 'ii⁷♭5', 'viiø⁷', '♭II⁷♯11'], 'correct' => 3],
            ['question' => 'Which jazz standard uses tritone subs heavily?', 'options' => ['Autumn Leaves', 'Giant Steps', 'Blue Monk', 'All the Things You Are'], 'correct' => 3],
            ['question' => 'The ♭II⁷ and V⁷ share which common tones?', 'options' => ['Root and fifth', 'Fifth and seventh', 'Third and root', '3 and ♭7 (the tritone interval)'], 'correct' => 3],
        ]);

        // Quiz 3: Jazz Harmony
        $this->createQuizWithQuestions($level, 3, 'Jazz Harmony', 'Complex jazz voicings, extended chords, and advanced progressions.', [
            ['question' => 'Which chord extension do you hear?', 'options' => ['♭9 (flat nine)', '♯9 (sharp nine)', '♭13 (flat thirteen)', '♯11 (sharp eleven)'], 'correct' => 3],
            ['question' => 'Identify the altered dominant:', 'options' => ['ii⁷', 'IVmaj⁷', 'vi⁷', 'V⁷♭9♯11'], 'correct' => 3],
            ['question' => 'Hear the ii—V—I in a minor key:', 'options' => ['ii⁷ → V⁷ → Imaj⁷', 'iii⁷ → VI⁷ → ii⁷', 'IV⁷ → VII⁷ → III⁷', 'iiø⁷ → V⁷♭9 → i⁷'], 'correct' => 3],
            ['question' => 'A maj⁷ chord contains:', 'options' => ['Root, ♭3, 5, ♭7', 'Root, 3, 5, ♭7', 'Root, ♭3, 5, 7', 'Root, 3, 5, 7 (major seventh)'], 'correct' => 3],
            ['question' => 'Which voicing is characteristic of jazz?', 'options' => ['Root in the melody', 'Fifth in the bass', 'All chord tones in root position', 'Guide tones (3 and 7) in the middle'], 'correct' => 3],
            ['question' => 'Hear the turnaround progression:', 'options' => ['I — IV — V — I', 'ii — V — I', 'I — ♭VII — IV — I', 'I — vi — ii — V — I'], 'correct' => 3],
            ['question' => 'A Coltrane changes progression is:', 'options' => ['A simple ii—V—I', 'A blues progression', 'A circle of fifths', 'Three keys a major third apart'], 'correct' => 3],
            ['question' => 'Identify the suspended chord:', 'options' => ['Add⁹ (add nine)', 'Maj⁷ (major seventh)', 'Dim⁷ (diminished seventh)', 'Sus⁴ (4 replaces 3)'], 'correct' => 3],
            ['question' => 'Hear the resolution of a ♯11 chord:', 'options' => ['♯11 resolves down to 3', '♯11 stays as a colour tone', '♯11 resolves to ♭7', '♯11 resolves up to 5'], 'correct' => 3],
            ['question' => 'The hallmark of jazz harmony is:', 'options' => ['Simple triads in root position', 'Power chords with distortion', 'Pedal tones with diatonic harmony', 'Extended and altered chords with voice leading'], 'correct' => 3],
        ]);
    }

    // =========================================================================
    // HELPER
    // =========================================================================

    /**
     * Create a quiz with 10 questions for the given level.
     *
     * @param EarTrainingLevel $level
     * @param int              $order
     * @param string           $title
     * @param string           $description
     * @param array            $questions Array of [ 'question' => string, 'options' => string[], 'correct' => int ]
     */
    private function createQuizWithQuestions(
        EarTrainingLevel $level,
        int              $order,
        string           $title,
        string           $description,
        array            $questions
    ): void {
        $quiz = $level->quizzes()->create([
            'title'       => $title,
            'description' => $description,
            'order'       => $order,
            'status'      => 'published',
        ]);

        $audioIndex = 0;
        foreach ($questions as $q) {
            EarTrainingQuestion::create([
                'ear_training_quiz_id' => $quiz->id,
                'question_text'        => $q['question'],
                'audio_url'            => self::AUDIO_URLS[$audioIndex % count(self::AUDIO_URLS)],
                'tonic_root_hint'      => 'TONIC ROOT ' . ($order) . '.' . ($audioIndex + 1) . ' (Tonic)<br>Listen for the resolution to the home chord. Focus on the function, not the pitch.',
                'options'              => $q['options'],
                'correct_answer'       => $q['correct'],
            ]);
            $audioIndex++;
        }
    }
}
