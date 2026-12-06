<?php

use App\Enums\QuestionStyle;
use App\Models\Card;
use App\Models\Deck;
use App\Models\User;
use App\Services\Ai\GenerationLimiter;
use App\Support\PhpIni;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'services.gemini.key' => 'test-key',
        'services.gemini.model' => 'gemini-test-flash',
        'services.gemini.fallback_model' => 'gemini-test-fallback',
        'services.gemini.quota_fallback_models' => [],
        'services.gemini.daily_limit' => 10,
    ]);

    // Retries wait between attempts; don't actually sleep in tests.
    Sleep::fake();

    $this->user = User::factory()->create();
    $this->deck = Deck::factory()->for($this->user)->create(['title' => 'Biology']);
    $this->actingAs($this->user);
});

/**
 * A successful Gemini generateContent reply whose text is $json.
 */
function geminiReply(string $json, int $status = 200): PromiseInterface
{
    return Http::response([
        'candidates' => [[
            'content' => ['role' => 'model', 'parts' => [['text' => $json]]],
            'finishReason' => 'STOP',
        ]],
    ], $status);
}

/**
 * @param  list<array{front: string, back: string}>  $cards
 */
function geminiCards(array $cards): PromiseInterface
{
    return geminiReply(json_encode(['cards' => $cards], JSON_THROW_ON_ERROR));
}

function notesFile(): UploadedFile
{
    return UploadedFile::fake()->createWithContent('notes.txt', "Photosynthesis happens in the chloroplast.\nMitochondria make ATP.");
}

function generator(Deck $deck): Testable
{
    return Livewire::test('pages::decks.generate', ['deck' => $deck]);
}

test('the generate page loads for the deck owner with the privacy note', function () {
    $this->get(route('decks.generate', $this->deck))
        ->assertOk()
        ->assertSee('Generate cards with AI')
        ->assertSee("Only upload files you have the right to use, and don't upload private or sensitive documents.")
        ->assertSee('AI can make mistakes, so check the cards before saving.')
        ->assertSee(route('privacy'))
        ->assertSee('10 AI generations left today.');
});

test('the deck page links to the generator', function () {
    $this->get(route('decks.show', $this->deck))
        ->assertOk()
        ->assertSee(route('decks.generate', $this->deck));
});

test('generating shows cards for review and saves nothing until confirmed', function () {
    Http::fake(['*' => geminiCards([
        ['front' => 'Where does photosynthesis happen?', 'back' => 'In the chloroplast'],
        ['front' => 'What do mitochondria make?', 'back' => 'ATP'],
    ])]);

    generator($this->deck)
        ->set('uploads', [notesFile()])
        ->set('count', 5)
        ->call('generate')
        ->assertHasNoErrors()
        ->assertSet('errorMessage', null)
        ->assertSee('Review your cards')
        ->assertSet('cards.0.front', 'Where does photosynthesis happen?') // textareas are filled by wire:model in the browser
        ->assertSet('cards.0.selected', true)
        ->assertSee('Add 2 cards to reviewer');

    expect(Card::count())->toBe(0);
});

test('confirming adds only the ticked cards, with the user\'s edits, to the deck', function () {
    Http::fake(['*' => geminiCards([
        ['front' => 'Q1', 'back' => 'A1'],
        ['front' => 'Q2', 'back' => 'A2'],
        ['front' => 'Q3', 'back' => 'A3'],
    ])]);

    generator($this->deck)
        ->set('uploads', [notesFile()])
        ->call('generate')
        ->set('cards.0.back', 'A1 edited')
        ->set('cards.1.selected', false)
        ->call('removeCard', 2)
        ->assertSee('Add 1 card to reviewer')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('decks.show', $this->deck));

    expect($this->deck->cards()->get(['front', 'back'])->toArray())
        ->toBe([['front' => 'Q1', 'back' => 'A1 edited']]);
});

test('cards can be saved into a new deck, which is only created on confirm', function () {
    Http::fake(['*' => geminiCards([['front' => 'Q1', 'back' => 'A1']])]);

    $component = generator($this->deck)
        ->set('uploads', [notesFile()])
        ->set('target', 'new')
        ->set('newDeckTitle', 'Chapter 3')
        ->call('generate');

    expect(Deck::count())->toBe(1);

    $component->call('save')->assertHasNoErrors();

    $new = Deck::where('title', 'Chapter 3')->sole();
    expect($new->user_id)->toBe($this->user->id)
        ->and($new->cards()->count())->toBe(1);
});

test('edited cards are validated before saving', function () {
    Http::fake(['*' => geminiCards([['front' => 'Q1', 'back' => 'A1']])]);

    generator($this->deck)
        ->set('uploads', [notesFile()])
        ->call('generate')
        ->set('cards.0.front', '')
        ->call('save')
        ->assertHasErrors(['cards.0.front' => 'required']);

    expect(Card::count())->toBe(0);
});

test('the request uses structured output, the configured model and the API key header', function () {
    Http::fake(['*' => geminiCards([['front' => 'Q', 'back' => 'A']])]);

    generator($this->deck)
        ->set('uploads', [notesFile()])
        ->set('count', 7)
        ->set('style', QuestionStyle::MultipleChoice->value)
        ->call('generate');

    Http::assertSent(function (Request $request) {
        $config = $request['generationConfig'];
        $parts = $request['contents'][0]['parts'];

        return $request->url() === 'https://generativelanguage.googleapis.com/v1beta/models/gemini-test-flash:generateContent'
            && $request->hasHeader('x-goog-api-key', 'test-key')
            && $config['responseMimeType'] === 'application/json'
            && $config['responseSchema']['properties']['cards']['type'] === 'ARRAY'
            && str_contains($parts[0]['text'], 'Photosynthesis happens in the chloroplast.') // TXT is sent as text
            && str_contains($parts[1]['text'], 'exactly 7 flashcards')
            && str_contains($parts[1]['text'], '"A) "')
            && str_contains($request['systemInstruction']['parts'][0]['text'], 'Use ONLY facts');
    });
});

test('the request asks for a low thinking level by default, so long card lists finish in time', function () {
    Http::fake(['*' => geminiCards([['front' => 'Q', 'back' => 'A']])]);

    generator($this->deck)->set('uploads', [notesFile()])->call('generate');

    Http::assertSent(fn (Request $request) => $request['generationConfig']['thinkingConfig'] === ['thinkingLevel' => 'low']);
});

test('an empty thinking level leaves the model default', function () {
    config(['services.gemini.thinking_level' => '']);
    Http::fake(['*' => geminiCards([['front' => 'Q', 'back' => 'A']])]);

    generator($this->deck)->set('uploads', [notesFile()])->call('generate');

    Http::assertSent(fn (Request $request) => ! array_key_exists('thinkingConfig', $request['generationConfig']));
});

test('PDFs and images are sent inline as base64 with their MIME type', function (string $name, string $contents, string $mime) {
    Http::fake(['*' => geminiCards([['front' => 'Q', 'back' => 'A']])]);

    generator($this->deck)
        ->set('uploads', [UploadedFile::fake()->createWithContent($name, $contents)])
        ->call('generate')
        ->assertSet('errorMessage', null);

    Http::assertSent(fn (Request $request) => $request['contents'][0]['parts'][0]['inlineData'] === [
        'mimeType' => $mime,
        'data' => base64_encode($contents),
    ]);
})->with([
    'pdf' => ['notes.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF", 'application/pdf'],
    'png' => ['page.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='), 'image/png'],
]);

test('the uploaded files are deleted after generating, even when generation fails', function (bool $succeeds) {
    Http::fake(['*' => $succeeds ? geminiCards([['front' => 'Q', 'back' => 'A']]) : Http::response(['error' => ['message' => 'boom']], 500)]);

    $component = generator($this->deck)->set('uploads', [notesFile(), UploadedFile::fake()->createWithContent('more.txt', 'More notes.')]);
    $tempPaths = array_map(fn ($file) => $file->getRealPath(), $component->get('uploads'));
    expect($tempPaths)->toHaveCount(2)
        ->each(fn ($path) => $path->toBeFile());

    $component->call('generate')->assertSet('uploads', []);

    foreach ($tempPaths as $path) {
        expect(file_exists($path))->toBeFalse();
    }
})->with(['success' => true, 'failure' => false]);

test('several files are sent together in one request, each labelled with its name', function () {
    Http::fake(['*' => geminiCards([['front' => 'Q', 'back' => 'A']])]);
    $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');

    generator($this->deck)
        ->set('uploads', [
            notesFile(),
            UploadedFile::fake()->createWithContent('page.png', $png),
            UploadedFile::fake()->createWithContent('chapter.pdf', "%PDF-1.4\n%%EOF"),
        ])
        ->call('generate')
        ->assertSet('errorMessage', null)
        ->assertSet('uploads', []);

    Http::assertSentCount(1);
    Http::assertSent(function (Request $request) use ($png) {
        $parts = $request['contents'][0]['parts'];

        return count($parts) === 7
            && $parts[0]['text'] === 'File 1: notes.txt'
            && str_contains($parts[1]['text'], 'Photosynthesis')
            && $parts[2]['text'] === 'File 2: page.png'
            && $parts[3]['inlineData'] === ['mimeType' => 'image/png', 'data' => base64_encode($png)]
            && $parts[4]['text'] === 'File 3: chapter.pdf'
            && $parts[5]['inlineData']['mimeType'] === 'application/pdf'
            && str_contains($parts[6]['text'], 'the 3 files above')
            && str_contains($parts[6]['text'], 'Use material from every file.');
    });
});

test('picking files adds them to the list, and more can be added later', function () {
    $component = generator($this->deck)
        ->set('newUploads', [notesFile(), UploadedFile::fake()->createWithContent('b.txt', 'B')])
        ->assertSet('newUploads', [])
        ->set('newUploads', [UploadedFile::fake()->createWithContent('c.txt', 'C')]);

    expect(array_map(fn ($file) => $file->getClientOriginalName(), $component->get('uploads')))
        ->toBe(['notes.txt', 'b.txt', 'c.txt']);

    $component->assertSee('3 files selected.')
        ->call('removeFile', 1);

    expect(array_map(fn ($file) => $file->getClientOriginalName(), $component->get('uploads')))
        ->toBe(['notes.txt', 'c.txt']);
});

test('bad files are not added to the list, and the message names them', function () {
    $component = generator($this->deck)
        ->set('newUploads', [notesFile(), UploadedFile::fake()->create('virus.exe', 10)]);

    expect($component->get('uploads'))->toHaveCount(1);
    $component->assertHasErrors('uploads')
        ->assertSee('"virus.exe": Please upload PDF, JPG, PNG, WEBP, TXT or DOCX files.');
});

test('at most 10 files can be added', function () {
    $files = array_map(fn (int $i) => UploadedFile::fake()->createWithContent("n{$i}.txt", "Note {$i}"), range(1, 12));

    $component = generator($this->deck)->set('newUploads', $files);

    expect($component->get('uploads'))->toHaveCount(10);
    $component->assertHasErrors('uploads')
        ->assertSee('you can add up to 10 files');
});

test('large photos are shrunk before sending', function () {
    $image = imagecreatetruecolor(3000, 2000);
    imagefill($image, 0, 0, (int) imagecolorallocate($image, 200, 100, 50));
    ob_start();
    imagepng($image);
    $png = (string) ob_get_clean();
    unset($image); // free the ~24 MB bitmap before the app makes its own copy to shrink

    Http::fake(['*' => geminiCards([['front' => 'Q', 'back' => 'A']])]);

    generator($this->deck)
        ->set('uploads', [UploadedFile::fake()->createWithContent('photo.png', $png)])
        ->call('generate')
        ->assertSet('errorMessage', null);

    Http::assertSent(function (Request $request) {
        $inline = $request['contents'][0]['parts'][0]['inlineData'];
        $size = getimagesizefromstring(base64_decode($inline['data']));

        return $inline['mimeType'] === 'image/jpeg' && $size[0] === 2048 && $size[1] === 1365;
    });
})->skip(! function_exists('imagecreatetruecolor'), 'GD is not installed');

test('files too big to send together are rejected before calling the API, and kept so one can be removed', function () {
    config(['services.gemini.max_request_mb' => 1]);
    $pdf = "%PDF-1.4\n".str_repeat('x', 600 * 1024);

    generator($this->deck)
        ->set('uploads', [
            UploadedFile::fake()->createWithContent('a.pdf', $pdf),
            UploadedFile::fake()->createWithContent('b.pdf', $pdf),
        ])
        ->call('generate')
        ->assertSee('These files are too big to send together')
        ->assertCount('uploads', 2);

    Http::assertNothingSent();
});

test('an unreadable file is named in the message and the files are kept', function () {
    generator($this->deck)
        ->set('uploads', [notesFile(), UploadedFile::fake()->createWithContent('scan.pdf', 'not really a pdf')])
        ->call('generate')
        ->assertSee('We could not read &quot;scan.pdf&quot;', escape: false)
        ->assertCount('uploads', 2);

    Http::assertNothingSent();
});

test('bad JSON from the model shows a friendly error and saves nothing', function (string $text) {
    Http::fake(['*' => geminiReply($text)]);

    generator($this->deck)
        ->set('uploads', [notesFile()])
        ->call('generate')
        ->assertSet('cards', [])
        ->assertSet('errorMessage', 'The AI returned something we could not understand. Please try again.')
        ->assertSee('The AI returned something we could not understand.');
})->with([
    'not json' => ['Sure! Here are your cards: ...'],
    'wrong shape' => ['{"flashcards": [{"q": "x"}]}'],
    'cards not a list' => ['{"cards": "nope"}'],
]);

test('invalid or empty cards from the model are dropped, extras are cut to the requested count', function () {
    $cards = [
        ['front' => '  Valid  ', 'back' => ' Yes '],
        ['front' => '', 'back' => 'missing front'],
        ['front' => 'no back'],
        ['front' => 'valid', 'back' => 'duplicate front (case-insensitive)'],
        'not an object',
    ];

    foreach (range(1, 10) as $i) {
        $cards[] = ['front' => "Q{$i}", 'back' => "A{$i}"];
    }

    Http::fake(['*' => geminiCards($cards)]);

    $component = generator($this->deck)
        ->set('uploads', [notesFile()])
        ->set('count', 5)
        ->call('generate');

    $generated = $component->get('cards');
    expect($generated)->toHaveCount(5)
        ->and($generated[0])->toBe(['front' => 'Valid', 'back' => 'Yes', 'selected' => true])
        ->and(array_column($generated, 'front'))->toBe(['Valid', 'Q1', 'Q2', 'Q3', 'Q4']);
});

test('the number of cards has no upper limit, and empty means as many as the file supports', function () {
    $cards = array_map(fn (int $i): array => ['front' => "Q{$i}", 'back' => "A{$i}"], range(1, 120));
    Http::fake(['*' => geminiCards($cards)]);

    $component = generator($this->deck)
        ->assertSet('count', null)
        ->assertSee('Leave empty to get as many cards as the files support.')
        ->set('uploads', [notesFile()])
        ->call('generate')
        ->assertHasNoErrors();

    expect($component->get('cards'))->toHaveCount(120);

    Http::assertSent(fn (Request $request) => str_contains($request['contents'][0]['parts'][1]['text'], 'as many flashcards as the file above supports')
        && $request['generationConfig']['maxOutputTokens'] === 65536);

    $component->call('save')->assertHasNoErrors();
    expect($this->deck->cards()->count())->toBe(120);
});

test('a large requested number of cards is accepted', function () {
    Http::fake(['*' => geminiCards([['front' => 'Q', 'back' => 'A']])]);

    generator($this->deck)
        ->set('uploads', [notesFile()])
        ->set('count', 250)
        ->call('generate')
        ->assertHasNoErrors();

    Http::assertSent(fn (Request $request) => str_contains($request['contents'][0]['parts'][1]['text'], 'exactly 250 flashcards'));
});

test('a reply cut off at the output limit keeps the cards that were finished', function () {
    Http::fake(['*' => Http::response([
        'candidates' => [[
            'content' => ['role' => 'model', 'parts' => [['text' => '{"cards":[{"front":"Q1","back":"A1"},{"front":"Q2","back":"A2"},{"front":"Q3","ba']]],
            'finishReason' => 'MAX_TOKENS',
        ]],
    ])]);

    $component = generator($this->deck)
        ->set('uploads', [notesFile()])
        ->call('generate')
        ->assertSet('errorMessage', null);

    expect(array_column($component->get('cards'), 'front'))->toBe(['Q1', 'Q2']);
});

test('an empty card list shows a friendly "no cards" message', function () {
    Http::fake(['*' => geminiCards([])]);

    generator($this->deck)
        ->set('uploads', [notesFile()])
        ->call('generate')
        ->assertSet('cards', [])
        ->assertSee('No flashcards could be made from this file.');
});

test('API errors show a friendly message', function (int $status, string $message, int $requests) {
    Http::fake(['*' => Http::response(['error' => ['code' => $status, 'message' => 'internal detail']], $status)]);

    generator($this->deck)
        ->set('uploads', [notesFile()])
        ->call('generate')
        ->assertSet('cards', [])
        ->assertSee($message, escape: false)
        ->assertDontSee('internal detail');

    Http::assertSentCount($requests);
})->with([
    // 429 / 400 are not retried: retrying would only burn quota or fail the same way.
    // A 429 moves on to the fallback model once (its quota is separate).
    'quota exceeded (429)' => [429, 'free quota is used up for now', 2],
    'bad request (400)' => [400, 'The AI service could not process this file right now.', 1],
    // Temporary errors: 2 tries on the main model + 2 on the fallback model.
    'overloaded (503)' => [503, 'is overloaded right now', 4],
    'server error (500)' => [500, 'The AI service could not process this file right now.', 4],
]);

test('when the free quota of the main model is used up, the fallback model is used at once', function () {
    Http::fake([
        '*/models/gemini-test-flash:generateContent' => Http::response(['error' => ['message' => 'quota']], 429),
        '*/models/gemini-test-fallback:generateContent' => geminiCards([['front' => 'From fallback', 'back' => 'A']]),
    ]);

    generator($this->deck)
        ->set('uploads', [notesFile()])
        ->call('generate')
        ->assertSet('errorMessage', null)
        ->assertSet('cards.0.front', 'From fallback');

    Http::assertSentCount(2); // no retry of the used-up model
});

test('when both models are out of quota, the Flash-Lite backup is used', function () {
    config(['services.gemini.quota_fallback_models' => ['gemini-test-lite']]);
    Http::fake([
        '*/models/gemini-test-flash:generateContent' => Http::response(['error' => ['message' => 'quota']], 429),
        '*/models/gemini-test-fallback:generateContent' => Http::response(['error' => ['message' => 'quota']], 429),
        '*/models/gemini-test-lite:generateContent' => geminiCards([['front' => 'From lite', 'back' => 'A']]),
    ]);

    generator($this->deck)
        ->set('uploads', [notesFile()])
        ->call('generate')
        ->assertSet('errorMessage', null)
        ->assertSet('cards.0.front', 'From lite');

    Http::assertSentCount(3);
});

test('a backup model Google does not offer is skipped, and the quota message is shown', function () {
    config(['services.gemini.quota_fallback_models' => ['gemini-test-missing']]);
    Http::fake([
        '*/models/gemini-test-missing:generateContent' => Http::response(['error' => ['message' => 'not found']], 404),
        '*' => Http::response(['error' => ['message' => 'quota']], 429),
    ]);

    generator($this->deck)
        ->set('uploads', [notesFile()])
        ->call('generate')
        ->assertSet('cards', [])
        ->assertSee('free quota is used up for now', escape: false);

    Http::assertSentCount(3);
});

test('the error alert matches the kind of problem and closes itself', function (int $status, string $kind, string $title) {
    Http::fake(['*' => Http::response(['error' => ['message' => 'x']], $status)]);

    generator($this->deck)
        ->set('uploads', [notesFile()])
        ->call('generate')
        ->assertSet('errorKind', $kind)
        ->assertSeeHtml('data-kind="'.$kind.'"')
        ->assertSee($title)
        ->assertSeeHtml('anim-alert-countdown')
        ->assertSeeHtml('aria-label="Close message"');
})->with([
    'quota used up' => [429, 'limit', 'AI limit reached for now'],
    'overloaded' => [503, 'busy', 'The AI is busy'],
    'other error' => [400, 'error', 'Something went wrong'],
]);

test('a temporary 503 is retried and then succeeds', function () {
    Http::fake(['*' => Http::sequence()
        ->push(['error' => ['message' => 'high demand']], 503)
        ->push(json_decode(geminiCards([['front' => 'Q', 'back' => 'A']])->wait()->getBody(), true))]);

    generator($this->deck)
        ->set('uploads', [notesFile()])
        ->call('generate')
        ->assertSet('errorMessage', null)
        ->assertSet('cards.0.front', 'Q');

    Http::assertSentCount(2);
    Sleep::assertSleptTimes(1);
});

test('when the main model stays overloaded, the fallback model is used', function () {
    config(['services.gemini.fallback_model' => 'gemini-fallback']);

    Http::fake([
        '*/models/gemini-test-flash:generateContent' => Http::response(['error' => ['message' => 'high demand']], 503),
        '*/models/gemini-fallback:generateContent' => geminiCards([['front' => 'From fallback', 'back' => 'A']]),
    ]);

    generator($this->deck)
        ->set('uploads', [notesFile()])
        ->call('generate')
        ->assertSet('errorMessage', null)
        ->assertSet('cards.0.front', 'From fallback');

    Http::assertSentCount(3); // main model twice, then the fallback once
});

test('an overloaded attempt does not count toward the daily limit, other failures do', function () {
    Http::fake(['*' => Http::response(['error' => ['message' => 'high demand']], 503)]);
    generator($this->deck)->set('uploads', [notesFile()])->call('generate');

    expect(app(GenerationLimiter::class)->remaining($this->user))->toBe(10);
});

test('a connection failure shows a friendly message', function () {
    Http::fake(fn () => throw new ConnectionException('cURL error 6: Could not resolve host'));

    generator($this->deck)
        ->set('uploads', [notesFile()])
        ->call('generate')
        ->assertSee('The AI service could not process this file right now.');
});

test('a request that runs out of time shows a friendly message instead of crashing', function () {
    Http::fake(fn () => throw new ConnectionException('cURL error 28: Operation timed out after 240000 milliseconds'));

    generator($this->deck)
        ->set('uploads', [notesFile()])
        ->set('count', 1000)
        ->call('generate')
        ->assertSet('cards', [])
        ->assertSee('The AI took too long to finish.')
        ->assertSet('uploads', []);
});

test('retries stop when the total time budget is used up', function () {
    config(['services.gemini.total_timeout' => 21]); // room for one try only (each try needs 20 s)
    Http::fake(['*' => Http::response(['error' => ['message' => 'high demand']], 503)]);

    generator($this->deck)
        ->set('uploads', [notesFile()])
        ->call('generate')
        ->assertSee('Google\'s AI is overloaded right now');

    Http::assertSentCount(1);
});

test('each user can generate 10 times a day, then gets a friendly message without calling the API', function () {
    Http::fake(['*' => geminiCards([['front' => 'Q', 'back' => 'A']])]);

    $component = generator($this->deck);

    foreach (range(1, 10) as $_) {
        $component->set('uploads', [notesFile()])->call('generate')->assertSet('errorMessage', null)->call('startOver');
    }

    $component->set('uploads', [notesFile()])
        ->call('generate')
        ->assertSet('cards', [])
        ->assertSee('You have used all 10 AI generations for today.');

    Http::assertSentCount(10);
    expect(app(GenerationLimiter::class)->remaining($this->user))->toBe(0);
});

test('the daily limit is per user', function () {
    $limiter = app(GenerationLimiter::class);
    foreach (range(1, 10) as $_) {
        $limiter->hit($this->user);
    }

    $other = User::factory()->create();

    expect($limiter->tooMany($this->user))->toBeTrue()
        ->and($limiter->tooMany($other))->toBeFalse()
        ->and($limiter->remaining($other))->toBe(10);
});

test('with no daily limit configured (the default), generations are unlimited', function () {
    config(['services.gemini.daily_limit' => 0]);
    app()->forgetInstance(GenerationLimiter::class);
    Http::fake(['*' => geminiCards([['front' => 'Q', 'back' => 'A']])]);

    $component = generator($this->deck)->assertDontSee('AI generations left today');

    foreach (range(1, 15) as $_) {
        $component->set('uploads', [notesFile()])->call('generate')->assertSet('errorMessage', null)->call('startOver');
    }

    Http::assertSentCount(15);
    expect(app(GenerationLimiter::class)->remaining($this->user))->toBeNull();
});

test('failed API calls still count towards the daily limit', function () {
    Http::fake(['*' => Http::response([], 500)]);

    generator($this->deck)->set('uploads', [notesFile()])->call('generate');

    expect(app(GenerationLimiter::class)->remaining($this->user))->toBe(9);
});

test('upload form validation', function (array $data, array $errors) {
    generator($this->deck)
        ->set($data)
        ->call('generate')
        ->assertHasErrors($errors);

    Http::assertNothingSent();
})->with([
    'no file' => [['count' => 10], ['uploads' => 'required']],
    'zero cards' => [['uploads' => [UploadedFile::fake()->createWithContent('a.txt', 'x')], 'count' => 0], ['count' => 'min']],
    'bad style' => [['uploads' => [UploadedFile::fake()->createWithContent('a.txt', 'x')], 'style' => 'essay'], ['style']],
    'wrong file type' => [['uploads' => [UploadedFile::fake()->create('virus.exe', 10)]], ['uploads.0' => 'extensions']],
    'file too big' => [['uploads' => [UploadedFile::fake()->create('big.pdf', 10241, 'application/pdf')]], ['uploads.0' => 'max']],
    'new deck without a title' => [['uploads' => [UploadedFile::fake()->createWithContent('a.txt', 'x')], 'target' => 'new'], ['newDeckTitle' => 'required']],
]);

test('a renamed file whose contents do not match its type is rejected before calling the API', function () {
    generator($this->deck)
        ->set('uploads', [UploadedFile::fake()->createWithContent('notes.pdf', 'this is not a pdf')])
        ->call('generate')
        ->assertSee('We could not read "notes.pdf".');

    Http::assertNothingSent();
});

test('a friendly message is shown when no API key is configured', function () {
    config(['services.gemini.key' => null]);

    $this->get(route('decks.generate', $this->deck))
        ->assertOk()
        ->assertSee('AI generation is not set up');

    generator($this->deck)->set('uploads', [notesFile()])->call('generate');
    Http::assertNothingSent();
});

describe('authorization', function () {
    beforeEach(function () {
        $this->intruder = User::factory()->create();
    });

    test('only the deck owner can open the generator for a deck', function () {
        $this->actingAs($this->intruder)
            ->get(route('decks.generate', $this->deck))
            ->assertForbidden();

        Livewire::actingAs($this->intruder)
            ->test('pages::decks.generate', ['deck' => $this->deck])
            ->assertForbidden();
    });

    test('a user cannot target another user\'s deck when generating', function () {
        Http::fake(['*' => geminiCards([['front' => 'Q', 'back' => 'A']])]);
        $mine = Deck::factory()->for($this->intruder)->create();

        Livewire::actingAs($this->intruder)
            ->test('pages::decks.generate', ['deck' => $mine])
            ->set('uploads', [notesFile()])
            ->set('targetDeckId', $this->deck->id) // someone else's deck
            ->call('generate')
            ->assertHasErrors(['targetDeckId' => 'exists']);

        Http::assertNothingSent();
    });

    test('a user cannot save generated cards into another user\'s deck', function () {
        Http::fake(['*' => geminiCards([['front' => 'Q', 'back' => 'A']])]);
        $mine = Deck::factory()->for($this->intruder)->create();

        Livewire::actingAs($this->intruder)
            ->test('pages::decks.generate', ['deck' => $mine])
            ->set('uploads', [notesFile()])
            ->call('generate')
            ->set('targetDeckId', $this->deck->id)
            ->call('save')
            ->assertHasErrors(['targetDeckId' => 'exists']);

        expect($this->deck->cards()->count())->toBe(0);
    });
});

function tinyPng(): string
{
    return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
}

test('a picked image or PDF can be viewed inline by its owner', function (string $name, string $contents, string $type) {
    $component = generator($this->deck)
        ->set('newUploads', [UploadedFile::fake()->createWithContent($name, $contents)]);

    $filename = $component->get('uploads')[0]->getFilename();

    $this->get(route('ai-uploads.preview', $filename))
        ->assertOk()
        ->assertHeader('Content-Type', $type)
        ->assertHeader('Content-Disposition', 'inline; filename="preview.'.pathinfo($name, PATHINFO_EXTENSION).'"')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertContent($contents);
})->with([
    'image' => ['page.png', tinyPng(), 'image/png'],
    'pdf' => ['notes.pdf', "%PDF-1.4\n%%EOF", 'application/pdf'],
]);

test('the preview window shows the picked file', function () {
    $component = generator($this->deck)
        ->set('newUploads', [UploadedFile::fake()->createWithContent('page.png', tinyPng())])
        ->call('openPreview', 0)
        ->assertSet('previewIndex', 0);

    $component->assertSeeHtml('data-test="file-preview"')
        ->assertSeeHtml(e(route('ai-uploads.preview', $component->get('uploads')[0]->getFilename())));
});

test('text files are previewed as the text the AI will read', function () {
    generator($this->deck)
        ->set('newUploads', [notesFile()])
        ->call('openPreview', 0)
        ->assertSee('This is the text the AI will read from the file.')
        ->assertSee('Photosynthesis happens in the chloroplast.');
});

test('files cannot be viewed by another user, or after they are removed or used', function () {
    Http::fake(['*' => geminiCards([['front' => 'Q', 'back' => 'A']])]);

    $component = generator($this->deck)->set('newUploads', [
        UploadedFile::fake()->createWithContent('a.png', tinyPng()),
        UploadedFile::fake()->createWithContent('b.png', tinyPng()),
    ]);
    [$first, $second] = array_map(fn ($file) => $file->getFilename(), $component->get('uploads'));

    $this->get(route('ai-uploads.preview', $first))->assertOk();

    // Another user (a different session) can't see it, even with the link.
    $session = session()->all();
    session()->flush();
    $this->actingAs(User::factory()->create())
        ->get(route('ai-uploads.preview', $first))
        ->assertNotFound();
    session()->put($session);
    $this->actingAs($this->user);

    // Removed: gone.
    $component->call('removeFile', 0);
    $this->get(route('ai-uploads.preview', $first))->assertNotFound();

    // Used for a generation: gone.
    $component->call('generate')->assertSet('errorMessage', null);
    $this->get(route('ai-uploads.preview', $second))->assertNotFound();
});

test('guests cannot use the preview route', function () {
    Auth::logout();

    $this->get(route('ai-uploads.preview', 'anything.bin'))->assertRedirect(route('login'));
});

test('the page never calls actions whose names Livewire reserves for uploads', function () {
    // In the browser, wire:click="removeUpload(…)" goes to Livewire's own upload
    // remover instead of our method, which crashed when removing a file.
    $html = generator($this->deck)
        ->set('newUploads', [notesFile(), UploadedFile::fake()->createWithContent('page.png', tinyPng())])
        ->html();

    expect($html)->toContain('wire:click="removeFile(0)"')
        ->not->toMatch('/wire:[a-z.]+="\s*(upload|uploadMultiple|removeUpload|cancelUpload)\s*\(/');
});

test('a number of cards that is not a whole number of at least 1 fails validation instead of crashing', function (string $count) {
    generator($this->deck)
        ->set('uploads', [notesFile()])
        ->set('count', $count)
        ->call('generate')
        ->assertHasErrors('count');

    Http::assertNothingSent();
})->with(['2.5', '1e', 'abc', '-3', '0']);

test('clearing the number of cards means no limit', function () {
    Http::fake(['*' => geminiCards([['front' => 'Q', 'back' => 'A']])]);

    generator($this->deck)
        ->set('count', '5')
        ->set('count', '')
        ->set('uploads', [notesFile()])
        ->call('generate')
        ->assertHasNoErrors();

    Http::assertSent(fn (Request $request) => str_contains($request['contents'][0]['parts'][1]['text'], 'as many flashcards as'));
});

test('a tampered target deck id fails validation instead of crashing', function () {
    Http::fake();

    generator($this->deck)
        ->set('targetDeckId', 'abc')
        ->set('uploads', [notesFile()])
        ->call('generate')
        ->assertHasErrors('targetDeckId');
});

test('when the browser upload itself fails, a clear message is shown', function (?string $errorsJson) {
    generator($this->deck)
        ->call('_uploadErrored', 'newUploads', $errorsJson, true)
        ->assertSeeHtml('data-test="upload-failed"')
        ->assertSee('Some files could not be uploaded.');
})->with([
    'over the server limit (no details)' => [null],
    'rejected by the upload rules' => [json_encode(['errors' => ['files.0' => ['The files.0 field must not be greater than 12288 kilobytes.']]])],
]);

test('the form states the real per-file size limit', function () {
    $expected = round(min(10 * 1024 * 1024, PhpIni::maxUploadBytes() > 0 ? PhpIni::maxUploadBytes() : PHP_INT_MAX) / 1024 / 1024, 1);

    generator($this->deck)->assertSee("Up to 10 files, {$expected} MB each.");
});

test('the "cards added" message names the reviewer', function () {
    Http::fake(['*' => geminiCards([['front' => 'Q1', 'back' => 'A1']])]);
    $this->deck->update(['title' => 'Cell Biology']);

    $component = generator($this->deck)
        ->set('uploads', [notesFile()])
        ->call('generate')
        ->call('save');

    expect(json_encode($component->effects).json_encode(session()->all()))->toContain('1 card added to \"Cell Biology\".');
});
