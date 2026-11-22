<?php

namespace Database\Seeders\Dev;

/**
 * Fixed cast and content for local testing. Fixed handles keep the seed repeatable and easy to wipe.
 */
final class DevWorld
{
    public const EMAIL_DOMAIN = 'st.knust.edu.gh';

    /** handle => [display name, bio, interests] */
    public const PEOPLE = [
        'ama.serwaa' => ['Ama Serwaa', 'Pharm 300 · Indece girl · will review your jollof', ['music', 'fashion', 'academics']],
        'kofi_builds' => ['Kofi Mensah', 'CompEng. Shipping side projects at 3am', ['technology', 'entrepreneurship', 'gaming']],
        'efya.k' => ['Efya Kyei', 'Arch studio survivor. Sketchbook always open', ['photography', 'fashion']],
        'yaw.d' => ['Yaw Darko', 'Unity Hall. Ball is life', ['sports', 'fitness', 'music']],
        'akosua.b' => ['Akosua Boateng', 'Law 200. Debate club. Ask me about moots', ['career', 'volunteering', 'academics']],
        'nana_kwame' => ['Nana Kwame', 'Mech Eng. Probably at the gym', ['fitness', 'sports', 'technology']],
        'adjoa.writes' => ['Adjoa Asante', 'English and Linguistics. Poems in my notes app', ['entertainment', 'music']],
        'kwesi.fx' => ['Kwesi Owusu', 'Shooting campus events. DM for portraits', ['photography', 'entertainment']],
        'esi.codes' => ['Esi Ansah', 'CS 400. Final year project panic era', ['technology', 'career', 'academics']],
        'kojo.vibes' => ['Kojo Appiah', 'Katanga. Afrobeats only', ['music', 'entertainment', 'gaming']],
        'abena.fit' => ['Abena Osei', 'Nursing. Morning runs round the stadium', ['fitness', 'volunteering']],
        // Unverified campus email, so their first message lands in Requests.
        'fiifi.new' => ['Fiifi Quansah', 'Fresher. Still finding my way round', ['gaming', 'technology']],
    ];

    public const UNVERIFIED = ['fiifi.new'];

    /** [author, body] */
    public const POSTS = [
        ['ama.serwaa', 'Who else heard the Indece vs Katanga chants from Pharmacy block? Hall week is not for the weak #hallweek'],
        ['kofi_builds', 'Built a bus tracker for the campus shuttles over the weekend. It only works when the bus actually comes, so 50% uptime #buildinpublic'],
        ['efya.k', 'Studio crit at 8am and I slept 2 hours. If you see me at Pent junction looking lost, no you did not'],
        ['yaw.d', 'Unity vs Conti on Saturday at the main pitch. Bring your voice #hallweek'],
        ['akosua.b', 'Moot court finals were intense. Shoutout to everyone who stayed till the end 🙏'],
        ['nana_kwame', 'Gym at 6am is a different breed. Only the real ones and the cleaners'],
        ['adjoa.writes', 'the harmattan came early\nand so did my deadlines\nneither asked permission'],
        ['kwesi.fx', 'Golden hour at the Great Hall hits different. Doing free portraits Friday 5pm, pull up #knustphotography'],
        ['esi.codes', 'Final year project update: the code works on my machine. Supervisor is not convinced'],
        ['kojo.vibes', 'Katanga night jams this Friday. DJ lineup dropping tomorrow 🔥 #hallweek'],
        ['abena.fit', 'Stadium run club, 5:30am Mon Wed Fri. All paces welcome, we wait for everyone'],
        ['ama.serwaa', 'Pharmacology exam tomorrow and I just found out there is a whole chapter I never opened. Pray for me'],
        ['kofi_builds', 'Hot take: Commercial Area waakye beats every other waakye on campus. Fight me'],
        ['esi.codes', 'Anyone in CS 400 with notes on the distributed systems lecture from Tuesday? Will pay in Fan Ice'],
        ['yaw.d', 'We won 2-1! Unity stand up #hallweek'],
        ['efya.k', 'Model finally done. 3 weeks, 2 glue burns, 1 emotional breakdown. Worth it'],
        ['kojo.vibes', 'Rank the top 3 Afrobeats songs this semester. I go first: anything that plays at 1am'],
        ['akosua.b', 'Reminder that the library closes at midnight during exams, not 2am. Learned that the hard way'],
    ];

    /** [post index, author, body] */
    public const COMMENTS = [
        [0, 'kojo.vibes', 'Katanga will always be louder, no debate'],
        [0, 'yaw.d', 'Unity has entered the chat'],
        [1, 'esi.codes', 'Send the repo, I want to see how you handle the GPS drift'],
        [1, 'nana_kwame', '50% uptime is generous honestly'],
        [3, 'nana_kwame', 'I will be there, front row'],
        [6, 'ama.serwaa', 'this is so real 😭'],
        [7, 'efya.k', 'Please I need new profile pics, saving a spot'],
        [8, 'kofi_builds', 'Works on my machine is a valid deployment strategy'],
        [12, 'ama.serwaa', 'Commercial Area waakye is mid. Ayeduase is where it is'],
        [12, 'abena.fit', 'Finally someone said it'],
        [13, 'kofi_builds', 'I have them. Fan Ice first though'],
        [14, 'kojo.vibes', 'Lucky goal. Rematch'],
    ];

    /** Ordered lines for chats with the person running the seed. 'me' marks their side. */
    public const CHATS = [
        'ama.serwaa' => [
            ['ama.serwaa', 'Hey! Are you going to the hall week jams on Friday?'],
            ['me', 'Thinking about it. Who is DJing?'],
            ['ama.serwaa', 'Kojo said the lineup drops tomorrow'],
            ['ama.serwaa', 'Come with us, we are meeting at Pent junction at 8'],
        ],
        'kofi_builds' => [
            ['kofi_builds', 'Bro the shuttle tracker thing, you want to help test it?'],
            ['me', 'For sure, send me the link'],
            ['kofi_builds', 'Will do tonight. It crashes if you look at it wrong so be gentle'],
        ],
        'esi.codes' => [
            ['me', 'Did you get the distributed systems notes?'],
            ['esi.codes', 'Kofi is sending them. I will forward to you'],
            ['esi.codes', 'Also are you free to study Thursday? Library, 4pm'],
        ],
    ];

    /** A message request: from someone unverified who the person running the seed does not follow. */
    public const REQUEST = ['fiifi.new', ['Hi! Sorry to message randomly, saw your post. Are you in the gaming club?', 'Trying to find people to play with on weekends']];

    /** A group chat with the person running the seed. */
    public const GROUP = [
        'title' => 'Hall week squad',
        'members' => ['ama.serwaa', 'kojo.vibes', 'yaw.d', 'efya.k'],
        'lines' => [
            ['kojo.vibes', 'Lineup is out!! Friday is going to be crazy'],
            ['yaw.d', 'After the match on Saturday we celebrate'],
            ['efya.k', 'I am coming straight from studio so do not judge my outfit'],
            ['ama.serwaa', 'Meeting at Pent junction 8pm sharp'],
        ],
    ];
}
