<?php

namespace App\Support;

use Carbon\CarbonInterface;

/**
 * Bible verses and quotes for the Inspiration page (a swipe-up feed, see pages/⚡inspiration).
 *
 * Verses are from the King James Version (public domain, so they may be shown freely;
 * most modern translations are copyrighted). Quotes are limited to ones with a reliable
 * source: many popular "study quotes" are misattributed, so those are left out.
 * Add more by appending to the lists. The feed starts with the day's verse and quote, then
 * keeps going without end: after the last one it reshuffles and starts over.
 */
final class Inspiration
{
    /**
     * @return list<array{text: string, source: string}>
     */
    public static function verses(): array
    {
        return [
            ['text' => 'I can do all things through Christ which strengtheneth me.', 'source' => 'Philippians 4:13'],
            ['text' => 'Trust in the LORD with all thine heart; and lean not unto thine own understanding. In all thy ways acknowledge him, and he shall direct thy paths.', 'source' => 'Proverbs 3:5–6'],
            ['text' => 'But they that wait upon the LORD shall renew their strength; they shall mount up with wings as eagles; they shall run, and not be weary; and they shall walk, and not faint.', 'source' => 'Isaiah 40:31'],
            ['text' => 'Be strong and of a good courage; be not afraid, neither be thou dismayed: for the LORD thy God is with thee whithersoever thou goest.', 'source' => 'Joshua 1:9'],
            ['text' => 'For I know the thoughts that I think toward you, saith the LORD, thoughts of peace, and not of evil, to give you an expected end.', 'source' => 'Jeremiah 29:11'],
            ['text' => 'Commit thy works unto the LORD, and thy thoughts shall be established.', 'source' => 'Proverbs 16:3'],
            ['text' => 'If any of you lack wisdom, let him ask of God, that giveth to all men liberally, and upbraideth not; and it shall be given him.', 'source' => 'James 1:5'],
            ['text' => 'And whatsoever ye do, do it heartily, as to the Lord, and not unto men.', 'source' => 'Colossians 3:23'],
            ['text' => 'And let us not be weary in well doing: for in due season we shall reap, if we faint not.', 'source' => 'Galatians 6:9'],
            ['text' => 'For the LORD giveth wisdom: out of his mouth cometh knowledge and understanding.', 'source' => 'Proverbs 2:6'],
            ['text' => 'For God hath not given us the spirit of fear; but of power, and of love, and of a sound mind.', 'source' => '2 Timothy 1:7'],
            ['text' => 'God is our refuge and strength, a very present help in trouble.', 'source' => 'Psalm 46:1'],
            ['text' => 'Come unto me, all ye that labour and are heavy laden, and I will give you rest.', 'source' => 'Matthew 11:28'],
            ['text' => 'Wisdom is the principal thing; therefore get wisdom: and with all thy getting get understanding.', 'source' => 'Proverbs 4:7'],
            ['text' => 'Thy word is a lamp unto my feet, and a light unto my path.', 'source' => 'Psalm 119:105'],
            ['text' => 'Fear thou not; for I am with thee: be not dismayed; for I am thy God: I will strengthen thee; yea, I will help thee.', 'source' => 'Isaiah 41:10'],
            ['text' => 'Casting all your care upon him; for he careth for you.', 'source' => '1 Peter 5:7'],
            ['text' => 'The LORD is my shepherd; I shall not want.', 'source' => 'Psalm 23:1'],
            ['text' => 'The LORD is my light and my salvation; whom shall I fear? the LORD is the strength of my life; of whom shall I be afraid?', 'source' => 'Psalm 27:1'],
            ['text' => 'I will instruct thee and teach thee in the way which thou shalt go: I will guide thee with mine eye.', 'source' => 'Psalm 32:8'],
            ['text' => 'I sought the LORD, and he heard me, and delivered me from all my fears.', 'source' => 'Psalm 34:4'],
            ['text' => 'Commit thy way unto the LORD; trust also in him; and he shall bring it to pass.', 'source' => 'Psalm 37:5'],
            ['text' => 'Be still, and know that I am God: I will be exalted among the heathen, I will be exalted in the earth.', 'source' => 'Psalm 46:10'],
            ['text' => 'Cast thy burden upon the LORD, and he shall sustain thee: he shall never suffer the righteous to be moved.', 'source' => 'Psalm 55:22'],
            ['text' => 'So teach us to number our days, that we may apply our hearts unto wisdom.', 'source' => 'Psalm 90:12'],
            ['text' => 'This is the day which the LORD hath made; we will rejoice and be glad in it.', 'source' => 'Psalm 118:24'],
            ['text' => 'I will lift up mine eyes unto the hills, from whence cometh my help. My help cometh from the LORD, which made heaven and earth.', 'source' => 'Psalm 121:1–2'],
            ['text' => 'Let the words of my mouth, and the meditation of my heart, be acceptable in thy sight, O LORD, my strength, and my redeemer.', 'source' => 'Psalm 19:14'],
            ['text' => 'The fear of the LORD is the beginning of knowledge: but fools despise wisdom and instruction.', 'source' => 'Proverbs 1:7'],
            ['text' => 'The fear of the LORD is the beginning of wisdom: and the knowledge of the holy is understanding.', 'source' => 'Proverbs 9:10'],
            ['text' => 'The hand of the diligent shall bear rule: but the slothful shall be under tribute.', 'source' => 'Proverbs 12:24'],
            ['text' => 'In all labour there is profit: but the talk of the lips tendeth only to penury.', 'source' => 'Proverbs 14:23'],
            ['text' => 'A man\'s heart deviseth his way: but the LORD directeth his steps.', 'source' => 'Proverbs 16:9'],
            ['text' => 'The heart of the prudent getteth knowledge; and the ear of the wise seeketh knowledge.', 'source' => 'Proverbs 18:15'],
            ['text' => 'Seest thou a man diligent in his business? he shall stand before kings; he shall not stand before mean men.', 'source' => 'Proverbs 22:29'],
            ['text' => 'Thou wilt keep him in perfect peace, whose mind is stayed on thee: because he trusteth in thee.', 'source' => 'Isaiah 26:3'],
            ['text' => 'It is of the LORD\'s mercies that we are not consumed, because his compassions fail not. They are new every morning: great is thy faithfulness.', 'source' => 'Lamentations 3:22–23'],
            ['text' => 'He hath shewed thee, O man, what is good; and what doth the LORD require of thee, but to do justly, and to love mercy, and to walk humbly with thy God?', 'source' => 'Micah 6:8'],
            ['text' => 'Be strong and of a good courage, fear not, nor be afraid of them: for the LORD thy God, he it is that doth go with thee; he will not fail thee, nor forsake thee.', 'source' => 'Deuteronomy 31:6'],
            ['text' => 'Take therefore no thought for the morrow: for the morrow shall take thought for the things of itself. Sufficient unto the day is the evil thereof.', 'source' => 'Matthew 6:34'],
            ['text' => 'Ask, and it shall be given you; seek, and ye shall find; knock, and it shall be opened unto you.', 'source' => 'Matthew 7:7'],
            ['text' => 'But Jesus beheld them, and said unto them, With men this is impossible; but with God all things are possible.', 'source' => 'Matthew 19:26'],
            ['text' => 'Jesus said unto him, If thou canst believe, all things are possible to him that believeth.', 'source' => 'Mark 9:23'],
            ['text' => 'Peace I leave with you, my peace I give unto you: not as the world giveth, give I unto you. Let not your heart be troubled, neither let it be afraid.', 'source' => 'John 14:27'],
            ['text' => 'These things I have spoken unto you, that in me ye might have peace. In the world ye shall have tribulation: but be of good cheer; I have overcome the world.', 'source' => 'John 16:33'],
            ['text' => 'And we know that all things work together for good to them that love God, to them who are the called according to his purpose.', 'source' => 'Romans 8:28'],
            ['text' => 'And be not conformed to this world: but be ye transformed by the renewing of your mind, that ye may prove what is that good, and acceptable, and perfect, will of God.', 'source' => 'Romans 12:2'],
            ['text' => 'Now the God of hope fill you with all joy and peace in believing, that ye may abound in hope, through the power of the Holy Ghost.', 'source' => 'Romans 15:13'],
            ['text' => 'Therefore, my beloved brethren, be ye stedfast, unmoveable, always abounding in the work of the Lord, forasmuch as ye know that your labour is not in vain in the Lord.', 'source' => '1 Corinthians 15:58'],
            ['text' => 'And he said unto me, My grace is sufficient for thee: for my strength is made perfect in weakness.', 'source' => '2 Corinthians 12:9'],
            ['text' => 'Being confident of this very thing, that he which hath begun a good work in you will perform it until the day of Jesus Christ.', 'source' => 'Philippians 1:6'],
            ['text' => 'And the peace of God, which passeth all understanding, shall keep your hearts and minds through Christ Jesus.', 'source' => 'Philippians 4:7'],
            ['text' => 'Rejoice evermore. Pray without ceasing. In every thing give thanks: for this is the will of God in Christ Jesus concerning you.', 'source' => '1 Thessalonians 5:16–18'],
            ['text' => 'Study to shew thyself approved unto God, a workman that needeth not to be ashamed, rightly dividing the word of truth.', 'source' => '2 Timothy 2:15'],
            ['text' => 'Now faith is the substance of things hoped for, the evidence of things not seen.', 'source' => 'Hebrews 11:1'],
            ['text' => 'Let us run with patience the race that is set before us.', 'source' => 'Hebrews 12:1'],
            ['text' => 'Blessed is the man that endureth temptation: for when he is tried, he shall receive the crown of life, which the Lord hath promised to them that love him.', 'source' => 'James 1:12'],
        ];
    }

    /**
     * @return list<array{text: string, source: string}>
     */
    public static function quotes(): array
    {
        return [
            ['text' => 'Education is the most powerful weapon which you can use to change the world.', 'source' => 'Nelson Mandela'],
            ['text' => 'The roots of education are bitter, but the fruit is sweet.', 'source' => 'Aristotle'],
            ['text' => 'Genius is one per cent inspiration, ninety-nine per cent perspiration.', 'source' => 'Thomas Edison'],
            ['text' => 'We are what we repeatedly do. Excellence, then, is not an act, but a habit.', 'source' => 'Will Durant'],
            ['text' => 'A journey of a thousand miles begins with a single step.', 'source' => 'Laozi, Tao Te Ching'],
            ['text' => 'Fall seven times, stand up eight.', 'source' => 'Japanese proverb'],
            ['text' => 'Kapag may tiyaga, may nilaga. (With patience, there is a reward.)', 'source' => 'Filipino proverb'],
            ['text' => 'Nasa Diyos ang awa, nasa tao ang gawa. (Mercy comes from God; the work is up to us.)', 'source' => 'Filipino proverb'],
            ['text' => 'A few cards every day beat a long cram the night before.', 'source' => 'Study tip'],
            ['text' => 'Getting a card wrong is part of learning it. Every "Again" makes the next answer stronger.', 'source' => 'Study tip'],
            ['text' => 'Rest is part of studying. Your brain stores what you learned while you sleep.', 'source' => 'Study tip'],
            ['text' => 'Say the answer before you flip the card. Trying to remember is what makes it stick.', 'source' => 'Study tip'],
            ['text' => 'No great thing is created suddenly, any more than a bunch of grapes or a fig.', 'source' => 'Epictetus, Discourses'],
            ['text' => 'While we are postponing, life speeds by.', 'source' => 'Seneca, Letters to Lucilius'],
            ['text' => 'Learning without thought is labour lost; thought without learning is perilous.', 'source' => 'Confucius, Analects'],
            ['text' => 'When you know a thing, to hold that you know it; and when you do not know a thing, to allow that you do not know it; this is knowledge.', 'source' => 'Confucius, Analects'],
            ['text' => 'If I have seen further it is by standing on the shoulders of Giants.', 'source' => 'Isaac Newton'],
            ['text' => 'Imagination is more important than knowledge.', 'source' => 'Albert Einstein'],
            ['text' => 'Well done is better than well said.', 'source' => 'Benjamin Franklin, Poor Richard\'s Almanack'],
            ['text' => 'Lost time is never found again.', 'source' => 'Benjamin Franklin, Poor Richard\'s Almanack'],
            ['text' => 'Knowledge is power.', 'source' => 'Francis Bacon'],
            ['text' => 'The more that you read, the more things you will know. The more that you learn, the more places you\'ll go.', 'source' => 'Dr. Seuss, I Can Read with My Eyes Shut!'],
            ['text' => 'If you can\'t fly then run, if you can\'t run then walk, if you can\'t walk then crawl, but whatever you do you have to keep moving forward.', 'source' => 'Martin Luther King Jr.'],
            ['text' => 'Slow and steady wins the race.', 'source' => 'Aesop, The Tortoise and the Hare'],
            ['text' => 'Little by little, one travels far.', 'source' => 'Spanish proverb'],
            ['text' => 'Per aspera ad astra. (Through hardships to the stars.)', 'source' => 'Latin saying'],
            ['text' => 'Rome was not built in a day.', 'source' => 'Proverb'],
            ['text' => 'Daig ng maagap ang masipag. (The one who starts early beats the one who only works hard.)', 'source' => 'Filipino proverb'],
            ['text' => 'Pag may itinanim, may aanihin. (What you plant, you will harvest.)', 'source' => 'Filipino proverb'],
            ['text' => 'Ang hindi marunong lumingon sa pinanggalingan ay hindi makararating sa paroroonan. (Whoever forgets where they came from will not reach where they are going.)', 'source' => 'Filipino proverb'],
            ['text' => 'Study in short sessions. Twenty focused minutes beat two distracted hours.', 'source' => 'Study tip'],
            ['text' => 'Explain it in your own words. If you can teach it, you know it.', 'source' => 'Study tip'],
            ['text' => 'Put your phone in another room while you review.', 'source' => 'Study tip'],
            ['text' => 'Mix your subjects. Switching topics helps your brain tell ideas apart.', 'source' => 'Study tip'],
            ['text' => 'Review the cards you missed first. That is where the learning is.', 'source' => 'Study tip'],
            ['text' => 'Start with the hardest subject while your mind is still fresh.', 'source' => 'Study tip'],
            ['text' => 'Progress, not perfection. Every card you review counts.', 'source' => 'Study tip'],
            ['text' => 'Drink some water and take a short walk between study sessions.', 'source' => 'Study tip'],
        ];
    }

    /**
     * Which item to show on a day: a different one each day, in order, the same all day.
     *
     * @param  list<mixed>  $items
     */
    public static function indexFor(array $items, CarbonInterface $day): int
    {
        return count($items) === 0 ? 0 : intdiv($day->copy()->startOfDay()->getTimestamp(), 86400) % count($items);
    }
}
