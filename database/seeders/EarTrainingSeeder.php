<?php

namespace Database\Seeders;

use App\Models\EarTrainingLevel;
use App\Models\EarTrainingQuestion;
use App\Models\EarTrainingQuiz;
use App\Models\EarTrainingQuizAttempt;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class EarTrainingSeeder extends Seeder
{
    private const AUDIO_URLS = [
        'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-1.mp3',
        'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-2.mp3',
        'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-3.mp3',
        'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-4.mp3',
        'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-5.mp3',
    ];

    public function run(): void
    {
        Schema::disableForeignKeyConstraints();
        EarTrainingQuizAttempt::truncate();
        EarTrainingQuestion::truncate();
        EarTrainingQuiz::truncate();
        EarTrainingLevel::truncate();
        Schema::enableForeignKeyConstraints();

        foreach ($this->levels() as $levelData) {
            $quizzes = $levelData['quizzes'];
            unset($levelData['quizzes']);

            $level = EarTrainingLevel::create($levelData);

            foreach ($quizzes as $quizData) {
                $this->createQuizWithQuestions($level, $quizData);
            }
        }
    }

    /* ------------------------------------------------------------------
     * Level definitions
     * ------------------------------------------------------------------ */

    private function levels(): array
    {
        return [
            // ── BEGINNER ──────────────────────────────────────────────────────
            [
                'level'              => 'beginner',
                'short_description'  => 'Core chord movements for beginners',
                'description'        => 'Recognise core functional movements: T-S-T, T-D-T, S-T-S. Short progressions with limited chords.',
                'motivational_quote' => 'Accuracy measures answers. Awareness measures growth. Both matter.',
                'is_premium'         => null,
                'icon'               => 'music_note',
                'is_guest_accessible'=> null,
                'quizzes' => [
                    $this->quiz('T and S Basics', 'Hear the difference between home (T) and departure (S).', ['T', 'S'], $this->beginnerSet1()),
                    $this->quiz('T, S and D', 'Hear home, departure, tension, and resolution.', ['T', 'S', 'D'], $this->beginnerSet2()),
                    $this->quiz('Four-Step Chains', 'Hear and identify the full T-S-D-T arc.', ['T', 'S', 'D', 'T'], $this->beginnerSet3()),
                ],
            ],

            // ── INTERMEDIATE ──────────────────────────────────────────────────
            [
                'level'              => 'intermediate',
                'short_description'  => 'Secondary dominants and borrowed chords',
                'description'        => 'Add secondary dominants and borrowed chords. Focus on voice leading and extended progressions.',
                'motivational_quote' => 'The ear that hears colour hears deeper than the ear that hears only notes.',
                'is_premium'         => null,
                'icon'               => 'graphic_eq',
                'is_guest_accessible'=> null,
                'quizzes' => [
                    $this->quiz('Secondary Dominants', 'Hear added tension introduced before a resolution.', ['V/V', 'V', 'I'], $this->intermediateSet1()),
                    $this->quiz('Borrowed Chords', 'Recognise chords borrowed from the parallel minor key.', ['I', 'bVII', 'IV'], $this->intermediateSet2()),
                    $this->quiz('Extended Progressions', 'Combine secondary dominants and borrowed chords in longer progressions.', ['I', 'V/V', 'V', 'bVI'], $this->intermediateSet3()),
                ],
            ],

            // ── ADVANCED ──────────────────────────────────────────────────────
            [
                'level'              => 'advance',
                'short_description'  => 'Modulations and jazz harmony',
                'description'        => 'Complex modulations, tritone substitutions, and advanced jazz harmony ear training.',
                'motivational_quote' => 'Mastery is a daily practice of listening deeper than yesterday.',
                'is_premium'         => null,
                'icon'               => 'piano',
                'is_guest_accessible'=> null,
                'quizzes' => [
                    $this->quiz('Modulations', 'Hear key changes and tonal centre shifts in context.', ['I', 'pivot', 'V'], $this->advancedSet1()),
                    $this->quiz('Tritone Substitutions', 'Identify tritone substitutions and chromatic bass movement.', ['ii7', 'bII7', 'I'], $this->advancedSet2()),
                    $this->quiz('Jazz Harmony', 'Hear extensions, altered dominants, and ii-V-I turnarounds.', ['ii7', 'V7alt', 'Imaj7'], $this->advancedSet3()),
                ],
            ],
        ];
    }

    private function quiz(string $title, string $description, array $focus, array $questions): array
    {
        return [
            'title'       => $title,
            'description' => $description,
            'focus'       => $focus,
            'questions'   => $questions,
        ];
    }

    /* ------------------------------------------------------------------
     * Beginner question sets
     * ------------------------------------------------------------------ */

    private function beginnerSet1(): array
    {
        return $this->formatAll([
            ['q' => 'The first chord you hear feels completely at rest. Which function is it?',                    'correct' => 'T → T',      'options' => ['T → T', 'S → T', 'T → S', 'S → S']],
            ['q' => 'A chord departs from the tonic and floats without tension. What is it?',                    'correct' => 'T → S',      'options' => ['T → S', 'S → T', 'T → T', 'D → T']],
            ['q' => 'You hear stability, then departure. Which two functions are moving?',                      'correct' => 'T → S',      'options' => ['T → S', 'S → D', 'D → T', 'T → T']],
            ['q' => 'A chord moves back home after floating. Which movement is this?',                           'correct' => 'S → T',      'options' => ['S → T', 'T → S', 'D → S', 'T → D']],
            ['q' => 'Which movement creates a sense of gentle departure from rest?',                             'correct' => 'T → S',      'options' => ['T → S', 'D → T', 'S → D', 'T → D']],
            ['q' => 'Home chord, then floating chord, then home again. What is the pattern?',                    'correct' => 'T → S → T',  'options' => ['T → S → T', 'T → D → T', 'S → D → T', 'T → T → T']],
            ['q' => 'The progression feels unresolved and departing. Which function dominates?',                  'correct' => 'S',          'options' => ['S', 'T', 'D', 'D → T']],
            ['q' => 'You hear the home chord twice in a row. Which pattern is this?',                            'correct' => 'T → T',      'options' => ['T → T', 'T → S', 'S → T', 'D → T']],
            ['q' => 'Which function always feels like a safe landing?',                                          'correct' => 'T',          'options' => ['T', 'S', 'D', 'T#']],
            ['q' => 'Which function bridges T and D by creating a sense of motion?',                             'correct' => 'S',          'options' => ['S', 'T', 'D', 'T#']],
        ]);
    }

    private function beginnerSet2(): array
    {
        return $this->formatAll([
            ['q' => 'A chord creates strong tension that must resolve. Which function is it?',                    'correct' => 'D',          'options' => ['D', 'T', 'S', 'D → S']],
            ['q' => 'The progression moves from rest into tension. Which movement is heard?',                    'correct' => 'T → D',      'options' => ['T → D', 'S → T', 'T → S', 'D → S']],
            ['q' => 'Which movement represents the most powerful resolution in tonal music?',                    'correct' => 'D → T',      'options' => ['D → T', 'T → S', 'S → D', 'T → D']],
            ['q' => 'You hear tension, then immediate relief. Which two functions played?',                      'correct' => 'D → T',      'options' => ['D → T', 'T → S', 'S → T', 'T → D']],
            ['q' => 'The classic primary cycle starts at home. What is the full pattern?',                       'correct' => 'T → S → D → T', 'options' => ['T → S → D → T', 'T → D → S → T', 'D → T → S → D', 'S → T → D → T']],
            ['q' => 'Which function has the core note 5 in FNH?',                                                'correct' => 'D',          'options' => ['D', 'T', 'S', 'T#']],
            ['q' => 'A floating chord then builds to extreme tension. What movement is this?',                   'correct' => 'S → D',      'options' => ['S → D', 'T → S', 'D → T', 'T → D']],
            ['q' => 'Which function has core note 3 in FNH?',                                                    'correct' => 'T',          'options' => ['T', 'S', 'D', 'T#']],
            ['q' => 'Which function has core note 6 in FNH?',                                                    'correct' => 'S',          'options' => ['S', 'T', 'D', 'D#']],
            ['q' => 'You hear departure, then tension, then home. What three functions played?',                  'correct' => 'S → D → T',  'options' => ['S → D → T', 'T → S → D', 'D → S → T', 'T → D → S']],
        ]);
    }

    private function beginnerSet3(): array
    {
        return $this->formatAll([
            ['q' => 'Which four-step cycle captures the complete harmonic journey?',                              'correct' => 'T → S → D → T', 'options' => ['T → S → D → T', 'T → D → S → T', 'S → D → T → S', 'D → T → S → D']],
            ['q' => 'After S, what function builds maximum tension?',                                            'correct' => 'D',          'options' => ['D', 'T', 'S', 'T#']],
            ['q' => 'What is the emotional arc of the T-S-D-T cycle?',                                           'correct' => 'Rest → Motion → Tension → Rest', 'options' => ['Rest → Motion → Tension → Rest', 'Motion → Rest → Tension → Motion', 'Tension → Rest → Motion → Tension', 'Rest → Tension → Motion → Rest']],
            ['q' => 'You hear a four-step pattern with tension in the third step. What is it?',                  'correct' => 'T → S → D → T', 'options' => ['T → S → D → T', 'T → D → S → T', 'S → T → D → S', 'D → S → T → D']],
            ['q' => 'What comes AFTER S in the primary cycle?',                                                  'correct' => 'D',          'options' => ['D', 'T', 'S#', 'T → D']],
            ['q' => 'What comes BEFORE D in the primary cycle?',                                                 'correct' => 'S',          'options' => ['S', 'T', 'D', 'T#']],
            ['q' => 'A musician plays four chords forming a complete story. Which cycle?',                       'correct' => 'T → S → D → T', 'options' => ['T → S → D → T', 'D → T → S → D', 'S → D → T → S', 'T → T → T → T']],
            ['q' => 'Which step in the T-S-D-T cycle creates departure from home?',                              'correct' => 'S',          'options' => ['S', 'D', 'T', 'T#']],
            ['q' => 'Which step in the T-S-D-T cycle drives toward resolution?',                                 'correct' => 'D',          'options' => ['D', 'S', 'T', 'S#']],
            ['q' => 'Which step in the T-S-D-T cycle provides final resolution?',                                'correct' => 'T (final)',  'options' => ['T (final)', 'D', 'S', 'T → D']],
        ]);
    }

    /* ------------------------------------------------------------------
     * Intermediate question sets
     * ------------------------------------------------------------------ */

    private function intermediateSet1(): array
    {
        return $this->formatAll([
            ['q' => 'A chord intensifies the pull toward the Dominant. What is it?',                             'correct' => 'V/V (Secondary Dominant)', 'options' => ['V/V (Secondary Dominant)', 'V/IV', 'bVII', 'IV']],
            ['q' => 'You hear extra tension before the main dominant arrives. What chord causes this?',          'correct' => 'V/V',        'options' => ['V/V', 'bVI', 'IV', 'ii']],
            ['q' => 'A secondary dominant resolves to the primary dominant. What is the pattern?',                'correct' => 'V/V → V → I', 'options' => ['V/V → V → I', 'V → V/V → I', 'ii → V → I', 'bVII → IV → I']],
            ['q' => 'Which borrowed chord adds a minor flavour in a major key?',                                 'correct' => 'bVII',       'options' => ['bVII', 'V/V', 'IV', 'ii']],
            ['q' => 'Intensified Dominant approach. Which pattern do you hear?',                                 'correct' => 'V/V → V',    'options' => ['V/V → V', 'IV → V', 'ii → V', 'bVI → V']],
            ['q' => 'What emotion does the secondary dominant V/V create?',                                      'correct' => 'Heightened anticipation before V', 'options' => ['Heightened anticipation before V', 'Gentle departure', 'Dark melancholy', 'Stable rest']],
            ['q' => 'Which chord adds extra urgency to a ii-V-I progression?',                                  'correct' => 'V/V before V', 'options' => ['V/V before V', 'bVII before I', 'IV after I', 'I before V']],
            ['q' => 'A dominant-type chord resolves to another dominant-type chord. This is called?',            'correct' => 'Secondary Dominant Motion', 'options' => ['Secondary Dominant Motion', 'Parallel Mode Mixture', 'Tritone Substitution', 'Deceptive Cadence']],
            ['q' => 'You hear V/IV in a major key. Which chord does it resolve to?',                             'correct' => 'IV',         'options' => ['IV', 'V', 'I', 'ii']],
            ['q' => 'Which common resolution does V/V → V represent emotionally?',                               'correct' => 'Double tension then full resolution', 'options' => ['Double tension then full resolution', 'Light floating then rest', 'Sudden shift to minor', 'Simple departure from home']],
        ]);
    }

    private function intermediateSet2(): array
    {
        return $this->formatAll([
            ['q' => 'A chord borrowed from the parallel minor creates a dark colour. Which is it?',              'correct' => 'bVI',        'options' => ['bVI', 'V/V', 'ii', 'IV']],
            ['q' => 'You hear a flat-seven chord in a major key. What mode does it borrow from?',                'correct' => 'Parallel Minor (Mixolydian)', 'options' => ['Parallel Minor (Mixolydian)', 'Lydian', 'Dorian', 'Phrygian']],
            ['q' => 'Which borrowed chord creates a "truck-driver modulation" feel?',                            'correct' => 'bVII',       'options' => ['bVII', 'bVI', 'bII', 'bIII']],
            ['q' => 'A chorus lifts suddenly using a chord borrowed from the minor. Which?',                     'correct' => 'bVI',        'options' => ['bVI', 'V/V', 'ii', 'IV/IV']],
            ['q' => 'Which combination creates the "Epic Rock Chorus" sound?',                                   'correct' => 'I → bVII → IV', 'options' => ['I → bVII → IV', 'I → V/V → V', 'ii → V → I', 'I → bVI → bVII']],
            ['q' => 'The bIII chord in a major key is borrowed from which scale?',                               'correct' => 'Parallel Minor / Aeolian', 'options' => ['Parallel Minor / Aeolian', 'Lydian', 'Mixolydian', 'Dorian']],
            ['q' => 'You hear a dark but stable chord before returning to Tonic. It is likely?',                 'correct' => 'bVI',        'options' => ['bVI', 'V', 'ii', 'IV']],
            ['q' => 'The bVII → I movement is sometimes called what?',                                           'correct' => 'Subtonic Cadence', 'options' => ['Subtonic Cadence', 'Deceptive Cadence', 'Half Cadence', 'Plagal Cadence']],
            ['q' => 'Which borrowing gives a song a cinematic, emotional quality?',                              'correct' => 'bVI from parallel minor', 'options' => ['bVI from parallel minor', 'V/V from adjacent key', 'IV from Lydian', 'bII from Phrygian']],
            ['q' => 'You hear I → bVI → bVII → I. This is an example of?',                                      'correct' => 'Modal Mixture / Borrowed Chords', 'options' => ['Modal Mixture / Borrowed Chords', 'Secondary Dominants', 'Tritone Substitution', 'Standard Primary Cycle']],
        ]);
    }

    private function intermediateSet3(): array
    {
        return $this->formatAll([
            ['q' => 'A long progression uses both V/V and bVII. What technique is in use?',                     'correct' => 'Combined Secondary Dominants & Borrowing', 'options' => ['Combined Secondary Dominants & Borrowing', 'Simple Diatonic Progression', 'Pure Modal Music', 'Pentatonic Movement']],
            ['q' => 'Extended progression: I → V/V → V → bVI → IV → I. How many chromaticisms?',               'correct' => '2 (V/V and bVI)', 'options' => ['2 (V/V and bVI)', '1 (only V/V)', '3 (V/V, bVI, and IV)', '0 (all diatonic)']],
            ['q' => 'Which chord signals a shift to darker territory mid-phrase?',                               'correct' => 'bVI',        'options' => ['bVI', 'V/V', 'ii7', 'IV']],
            ['q' => 'A V/V before V intensifies which part of the T-S-D-T cycle?',                              'correct' => 'The D function', 'options' => ['The D function', 'The S function', 'The T function', 'All functions equally']],
            ['q' => 'An extended progression that resolves deceptively to bVI instead of I. What cadence?',      'correct' => 'Deceptive Cadence', 'options' => ['Deceptive Cadence', 'Perfect Authentic Cadence', 'Half Cadence', 'Plagal Cadence']],
            ['q' => 'Which two types of colour can be layered in an extended progression?',                      'correct' => 'Secondary Dominant tension + Borrowed minor colour', 'options' => ['Secondary Dominant tension + Borrowed minor colour', 'Diatonic movement + modal stasis', 'Pentatonic + chromatic', 'Tonal + atonal']],
            ['q' => 'You hear I → V/V → V → I. Which extra step was added vs. a basic V → I?',                 'correct' => 'V/V (secondary dominant approach)', 'options' => ['V/V (secondary dominant approach)', 'bVII (borrowed chord)', 'ii (subdominant)', 'bVI (parallel minor)']],
            ['q' => 'A bVII before a final I resolves how?',                                                     'correct' => 'Stepwise (flat-seven down to one)', 'options' => ['Stepwise (flat-seven down to one)', 'Leap up a tritone', 'Leap down a fifth', 'Chromatic half-step up']],
            ['q' => 'Which progression is the basis of the "Classic Pop Turnaround"?',                           'correct' => 'I → V → vi → IV', 'options' => ['I → V → vi → IV', 'I → bVII → bVI → V', 'ii → V/V → V → I', 'I → IV → bVII → I']],
            ['q' => 'In FNH terms, adding V/V before V is best described as?',                                  'correct' => 'Intensifying the D function with a secondary approach', 'options' => ['Intensifying the D function with a secondary approach', 'Replacing T with a substitute', 'Borrowing S from a parallel key', 'Creating a whole-tone scale']],
        ]);
    }

    /* ------------------------------------------------------------------
     * Advanced question sets
     * ------------------------------------------------------------------ */

    private function advancedSet1(): array
    {
        return $this->formatAll([
            ['q' => 'A key change is confirmed when a new tonic feels like home. This is called?',               'correct' => 'Modulation',  'options' => ['Modulation', 'Borrowed Chord', 'Tritone Substitution', 'Modal Mixture']],
            ['q' => 'A chord that belongs to both the old and new key is called?',                               'correct' => 'Pivot Chord', 'options' => ['Pivot Chord', 'Secondary Dominant', 'Enharmonic Equivalent', 'Blue Note']],
            ['q' => 'You hear the home shift up a perfect fifth. This is called?',                               'correct' => 'Modulation to the Dominant (up a 5th)', 'options' => ['Modulation to the Dominant (up a 5th)', 'Modal Interchange', 'Tritone Sub', 'Deceptive Cadence']],
            ['q' => 'A sudden modulation with no preparation is called?',                                        'correct' => 'Direct Modulation', 'options' => ['Direct Modulation', 'Common Chord Modulation', 'Enharmonic Modulation', 'Sequential Modulation']],
            ['q' => 'Which modulation technique uses a chord re-interpreted in a new key?',                      'correct' => 'Common Chord (Pivot) Modulation', 'options' => ['Common Chord (Pivot) Modulation', 'Direct Modulation', 'Sequential Modulation', 'Modal Mixture']],
            ['q' => 'A V7 chord re-interpreted as a German Augmented Sixth is an example of?',                  'correct' => 'Enharmonic Modulation', 'options' => ['Enharmonic Modulation', 'Common Chord Modulation', 'Direct Modulation', 'Deceptive Cadence']],
            ['q' => 'The tonal centre rises by a semitone mid-phrase. This is called?',                          'correct' => 'Half-Step Modulation', 'options' => ['Half-Step Modulation', 'Diatonic Modulation', 'Enharmonic Modulation', 'Pivot Chord Modulation']],
            ['q' => 'In FNH, which function acts as a bridge when modulating to a new key?',                     'correct' => 'The pivot chord reinterpreted between D and T roles', 'options' => ['The pivot chord reinterpreted between D and T roles', 'A borrowed S chord', 'A secondary V/V', 'The original T chord frozen in place']],
            ['q' => 'What does "tonal centre shift" mean in ear training?',                                     'correct' => 'A new note becomes the perceived home pitch', 'options' => ['A new note becomes the perceived home pitch', 'The tempo changes', 'The dynamics shift dramatically', 'A new time signature begins']],
            ['q' => 'In a well-executed modulation, what provides continuity between keys?',                     'correct' => 'A shared pivot chord or chromatic voice leading', 'options' => ['A shared pivot chord or chromatic voice leading', 'A sudden silence', 'A drum fill', 'Returning to the original key immediately']],
        ]);
    }

    private function advancedSet2(): array
    {
        return $this->formatAll([
            ['q' => 'A tritone substitution replaces the Dominant with a chord a tritone away. What is the bII7?', 'correct' => 'bII7 (Neapolitan dominant)', 'options' => ['bII7 (Neapolitan dominant)', 'V/IV', 'bVI', 'bVII']],
            ['q' => 'The defining feature of a tritone substitution is?',                                      'correct' => 'Same tritone interval as the original dominant', 'options' => ['Same tritone interval as the original dominant', 'Same root as the original dominant', 'Same fifth as the original tonic', 'Borrowed from a parallel minor']],
            ['q' => 'In the progression ii7 → bII7 → Imaj7, what replaces V7?',                                'correct' => 'bII7',       'options' => ['bII7', 'V/V', 'bVII', 'vi']],
            ['q' => 'Tritone substitution creates which type of bass movement?',                                'correct' => 'Chromatic half-step descent to the tonic', 'options' => ['Chromatic half-step descent to the tonic', 'Perfect fifth descent', 'Whole-step ascent', 'Tritone leap']],
            ['q' => 'Where does the bII7 chord most commonly appear in a jazz progression?',                    'correct' => 'Before the Imaj7 (tonic)', 'options' => ['Before the Imaj7 (tonic)', 'Before ii7', 'After Imaj7', 'As the tonic substitute']],
            ['q' => 'In C major, G7 is V7. Its tritone substitute is?',                                        'correct' => 'Db7 (bII7)', 'options' => ['Db7 (bII7)', 'Ab7', 'F7', 'Bb7']],
            ['q' => 'Which voice in a tritone substitution is shared with the original dominant?',              'correct' => 'The guide tones (3rd and 7th)', 'options' => ['The guide tones (3rd and 7th)', 'The root and fifth', 'The root only', 'The fifth only']],
            ['q' => 'You hear chromatic bass motion: E – Eb – D. What happened on Eb?',                        'correct' => 'A tritone substitution of the dominant', 'options' => ['A tritone substitution of the dominant', 'A borrowed bII chord', 'A Neapolitan cadence', 'A secondary dominant']],
            ['q' => 'Tritone substitutions are most associated with which style?',                              'correct' => 'Jazz (bebop and post-bop)', 'options' => ['Jazz (bebop and post-bop)', 'Classical counterpoint', 'Blues (12-bar)', 'Folk harmony']],
            ['q' => 'A tritone substitution resolves with a half-step motion. This is musically described as?', 'correct' => 'Smooth chromatic voice leading', 'options' => ['Smooth chromatic voice leading', 'Parallel fifths', 'Contrary motion', 'Open voicing']],
        ]);
    }

    private function advancedSet3(): array
    {
        return $this->formatAll([
            ['q' => 'Imaj7 as the tonic in jazz harmony contains which extra note beyond the basic triad?',    'correct' => 'Major 7th (7)', 'options' => ['Major 7th (7)', 'Minor 7th (b7)', 'Augmented 5th (#5)', 'Flat 9th (b9)']],
            ['q' => 'A V7alt chord may include which alterations?',                                             'correct' => 'b9, #9, b5/#11, b13', 'options' => ['b9, #9, b5/#11, b13', 'Only b9 and #9', 'Major 7th only', 'No alterations']],
            ['q' => 'Which jazz scale is most commonly played over a V7alt chord?',                             'correct' => 'Altered Scale (7th mode of melodic minor)', 'options' => ['Altered Scale (7th mode of melodic minor)', 'Dorian Mode', 'Mixolydian Mode', 'Whole Tone Scale']],
            ['q' => 'A ii7 chord in jazz is typically which quality?',                                          'correct' => 'Minor 7th (Dm7 in C)', 'options' => ['Minor 7th (Dm7 in C)', 'Major 7th', 'Half-diminished', 'Dominant 7th']],
            ['q' => 'The jazz ii-V-I is the FNH equivalent of which functional cycle?',                         'correct' => 'S → D → T',  'options' => ['S → D → T', 'T → S → D', 'D → T → S', 'T → D → S']],
            ['q' => 'A turnaround at the end of a jazz chorus commonly uses which progression?',                'correct' => 'I → vi → ii → V', 'options' => ['I → vi → ii → V', 'I → IV → V → I', 'ii → V → bII7 → I', 'I → bVII → bVI → V']],
            ['q' => 'What extension gives Imaj7 an even brighter, floating colour?',                            'correct' => '#11 (Lydian Extension)', 'options' => ['#11 (Lydian Extension)', 'b9', 'b13', '#9']],
            ['q' => 'In jazz, a "shell voicing" for a V7alt chord uses which two notes?',                      'correct' => '3rd and 7th (guide tones)', 'options' => ['3rd and 7th (guide tones)', 'Root and 5th', 'Root and 3rd', '5th and 7th']],
            ['q' => 'What makes ii7 → V7alt → Imaj7 sound more sophisticated than a basic ii-V-I?',            'correct' => 'Chromatic alterations on V create more tension and resolution', 'options' => ['Chromatic alterations on V create more tension and resolution', 'The ii7 chord is replaced', 'Imaj7 becomes a dominant', 'The progression is modal']],
            ['q' => 'In FNH terms, what does the V7alt chord do within the D function?',                        'correct' => 'Intensifies D with chromatic colour for a richer resolution', 'options' => ['Intensifies D with chromatic colour for a richer resolution', 'Replaces D with S', 'Shifts the tonic to a new centre', 'Removes all harmonic tension']],
        ]);
    }

    /* ------------------------------------------------------------------
     * Helpers
     * ------------------------------------------------------------------ */

    private function formatAll(array $raw): array
    {
        $result = [];
        foreach ($raw as $idx => $q) {
            $options = $q['options'];
            $correctText = $q['correct'];

            // Shuffle options so the correct answer moves to a random position
            $shuffled = $this->shuffleWithCorrect($options, $correctText);

            $result[] = [
                'question_text'               => $q['q'],
                'audio_url'                   => self::AUDIO_URLS[$idx % count(self::AUDIO_URLS)],
                'tonic_root_hint'             => 'Focus on note ' . ($idx + 1) . ' — listen for the pull toward resolution.',
                'tonic_root_hint_description' => 'Pay attention to where the phrase wants to land. The tonic always feels like gravity calling you home.',
                'options'                     => $shuffled['options'],
                'correct_answer'              => $shuffled['correct_index'],
                'correct_answer_description'  => 'The correct answer is "' . $correctText . '". ' . $q['q'],
            ];
        }

        return $result;
    }

    /**
     * Shuffle an array of option strings while tracking where the correct
     * answer ends up, so the correct_answer index always matches.
     *
     * @param  array<string>  $options  The option strings
     * @param  string  $correctText  The correct answer text to find
     * @return array{options: array, correct_index: int}
     */
    private function shuffleWithCorrect(array $options, string $correctText): array
    {
        // Get the original indexes
        $indexes = array_keys($options);
        shuffle($indexes);

        $shuffled = [];
        $correctIndex = 0;

        foreach ($indexes as $newIndex => $oldIndex) {
            $shuffled[] = $options[$oldIndex];
            if ($options[$oldIndex] === $correctText) {
                $correctIndex = $newIndex;
            }
        }

        return [
            'options' => $shuffled,
            'correct_index' => $correctIndex,
        ];
    }

    private function createQuizWithQuestions(EarTrainingLevel $level, array $quizData): void
    {
        $quiz = $level->quizzes()->create([
            'title'       => $quizData['title'],
            'description' => $quizData['description'],
            'is_premium'  => (bool) $level->is_premium,
            'status'      => 'published',
        ]);

        foreach ($quizData['questions'] as $q) {
            EarTrainingQuestion::create([
                'ear_training_quiz_id'        => $quiz->id,
                'question_text'               => $q['question_text'],
                'audio_url'                   => $q['audio_url'],
                'tonic_root_hint'             => $q['tonic_root_hint'],
                'tonic_root_hint_description' => $q['tonic_root_hint_description'],
                'options'                     => $q['options'],
                'correct_answer'              => $q['correct_answer'],
                'correct_answer_description'  => $q['correct_answer_description'],
            ]);
        }
    }
}
