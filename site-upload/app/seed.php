<?php
declare(strict_types=1);

/** Default content created by install.php. Safe to run once on an empty database. */
function seed_defaults(): void
{
    $now = now_utc();
    $cats = [
        ['building', '#FF6B5B', '#FFE4E0', 1, [
            'en' => ['Building', 'Magnetic tiles and building blocks for spatial thinking, patience and big imaginations.'],
            'he' => ['הרכבה', 'אריחים מגנטיים וקוביות בנייה לחשיבה מרחבית, סבלנות ודמיון גדול.'],
            'ar' => ['تركيب', 'بلاطات مغناطيسية ومكعبات بناء للتفكير المكاني والصبر والخيال الواسع.'],
        ]],
        ['montessori', '#1FA59A', '#D7F2EF', 2, [
            'en' => ['Montessori', 'Calm, hands-on toys for little ones learning focus and fine motor skills.'],
            'he' => ['מונטסורי', 'צעצועים רגועים וידניים לקטנטנים שלומדים ריכוז ומוטוריקה עדינה.'],
            'ar' => ['مونتيسوري', 'ألعاب هادئة وعملية للصغار لتعلّم التركيز والمهارات الحركية الدقيقة.'],
        ]],
        ['stem', '#FFC93C', '#FFF1C7', 3, [
            'en' => ['STEM', 'Science kits, circuits and coding toys for curious minds who ask why.'],
            'he' => ['STEM', 'ערכות מדע, מעגלים חשמליים וצעצועי תכנות לסקרנים ששואלים למה.'],
            'ar' => ['STEM', 'أدوات علوم ودوائر كهربائية وألعاب برمجة للعقول الفضولية.'],
        ]],
    ];
    foreach ($cats as [$slug, $color, $tint, $sort, $tr]) {
        q('INSERT IGNORE INTO categories (slug, color, tint, sort, created_at) VALUES (?,?,?,?,?)', [$slug, $color, $tint, $sort, $now]);
        $id = (int)val('SELECT id FROM categories WHERE slug = ?', [$slug]);
        foreach ($tr as $l => [$name, $desc]) {
            q('INSERT IGNORE INTO category_translations (category_id, lang, name, description) VALUES (?,?,?,?)', [$id, $l, $name, $desc]);
        }
    }

    $pages = [
        ['affiliate-disclosure', 1, [
            'en' => ['Affiliate disclosure', "Owlio Toys is reader-supported. Some links on this site are affiliate links to AliExpress.\n\nWhen you click one of these links and buy something, we may earn a small commission. **You pay the same price** – the commission comes from AliExpress, not from you.\n\n## How this affects our picks\n\nIt doesn't. We choose toys by ratings, age safety and learning value. A toy with a higher commission does not get a better spot.\n\n## Questions\n\nWrite to us at [owliotoys@gmail.com](mailto:owliotoys@gmail.com)."],
            'he' => ['גילוי נאות על קישורי שותפים', "Owlio Toys נתמך על ידי הקוראים. חלק מהקישורים באתר הם קישורי שותפים לעליאקספרס.\n\nכשאתם לוחצים על קישור כזה וקונים משהו, אנחנו עשויים לקבל עמלה קטנה. **המחיר שלכם לא משתנה.** את העמלה משלמת עליאקספרס, לא אתם.\n\n## איך זה משפיע על ההמלצות שלנו\n\nזה לא משפיע. אנחנו בוחרים צעצועים לפי דירוג, התאמה לגיל וערך לימודי. צעצוע עם עמלה גבוהה יותר לא מקבל מקום טוב יותר.\n\n## שאלות\n\nכתבו לנו ל-[owliotoys@gmail.com](mailto:owliotoys@gmail.com)."],
            'ar' => ['الإفصاح عن روابط العمولة', "موقع Owlio Toys مدعوم من القرّاء. بعض الروابط في هذا الموقع هي روابط تسويق بالعمولة إلى AliExpress.\n\nعندما تنقرون على أحد هذه الروابط وتشترون شيئاً، قد نحصل على عمولة صغيرة. **السعر الذي تدفعونه لا يتغيّر**، فالعمولة تدفعها AliExpress وليس أنتم.\n\n## كيف يؤثر ذلك على اختياراتنا\n\nلا يؤثر. نختار الألعاب حسب التقييمات والملاءمة للعمر والقيمة التعليمية. اللعبة ذات العمولة الأعلى لا تحصل على مكان أفضل.\n\n## أسئلة\n\nراسلونا على [owliotoys@gmail.com](mailto:owliotoys@gmail.com)."],
        ]],
        ['privacy-policy', 2, [
            'en' => ['Privacy policy', "This is a starter privacy policy. Please review it, ideally with a lawyer, before relying on it.\n\n## What we collect\n\n- When you click a product link, we record the product, the site language, the page you came from and a one-way hashed version of your IP address. We use this to count clicks. We cannot see your IP address from the hash.\n- If analytics is turned on, our analytics provider may use cookies to measure visits.\n\n## What we don't collect\n\nWe don't ask for your name, email or payment details. Purchases happen on AliExpress, under AliExpress's own privacy policy.\n\n## Contact\n\n[owliotoys@gmail.com](mailto:owliotoys@gmail.com)"],
            'he' => ['מדיניות פרטיות', "זו מדיניות פרטיות בסיסית. כדאי לעבור עליה, רצוי עם עורך דין, לפני שמסתמכים עליה.\n\n## מה אנחנו אוספים\n\n- כשלוחצים על קישור למוצר, אנחנו שומרים את המוצר, שפת האתר, הדף שממנו הגעתם וגרסה מוצפנת חד-כיוונית של כתובת ה-IP שלכם. אנחנו משתמשים בזה כדי לספור קליקים, ולא יכולים לשחזר מזה את כתובת ה-IP.\n- אם כלי סטטיסטיקה מופעל, ספק הסטטיסטיקה עשוי להשתמש בעוגיות כדי למדוד ביקורים.\n\n## מה אנחנו לא אוספים\n\nאנחנו לא מבקשים שם, מייל או פרטי תשלום. הרכישות מתבצעות בעליאקספרס, לפי מדיניות הפרטיות של עליאקספרס.\n\n## יצירת קשר\n\n[owliotoys@gmail.com](mailto:owliotoys@gmail.com)"],
            'ar' => ['سياسة الخصوصية', "هذه سياسة خصوصية أولية. يُرجى مراجعتها، ويُفضّل مع محامٍ، قبل الاعتماد عليها.\n\n## ما الذي نجمعه\n\n- عند النقر على رابط منتج، نسجّل المنتج ولغة الموقع والصفحة التي جئتم منها ونسخة مشفّرة باتجاه واحد من عنوان IP الخاص بكم. نستخدم ذلك لعدّ النقرات، ولا يمكننا استرجاع عنوان IP من هذه النسخة.\n- إذا كانت أداة الإحصاءات مفعّلة، فقد يستخدم مزوّدها ملفات تعريف الارتباط لقياس الزيارات.\n\n## ما الذي لا نجمعه\n\nلا نطلب الاسم أو البريد الإلكتروني أو بيانات الدفع. تتم المشتريات على AliExpress وفق سياسة الخصوصية الخاصة بها.\n\n## التواصل\n\n[owliotoys@gmail.com](mailto:owliotoys@gmail.com)"],
        ]],
    ];
    foreach ($pages as [$slug, $sort, $tr]) {
        q('INSERT IGNORE INTO pages (slug, in_footer, sort, created_at, updated_at) VALUES (?,1,?,?,?)', [$slug, $sort, $now, $now]);
        $id = (int)val('SELECT id FROM pages WHERE slug = ?', [$slug]);
        foreach ($tr as $l => [$title, $body]) {
            q('INSERT IGNORE INTO page_translations (page_id, lang, title, body) VALUES (?,?,?,?)', [$id, $l, $title, $body]);
        }
    }

    $defaults = [
        'social_tiktok' => 'https://www.tiktok.com/@owliotoys',
        'social_instagram' => 'https://www.instagram.com/owliotoys',
        'social_youtube' => 'https://www.youtube.com/@owliotoys',
        'social_pinterest' => '',
        'social_facebook' => '',
        'contact_email' => 'owliotoys@gmail.com',
        'ga_id' => '',
        'show_prices' => '1',
        'show_orders' => '0',
    ];
    foreach ($defaults as $k => $v) {
        q('INSERT IGNORE INTO settings (skey, svalue) VALUES (?, ?)', [$k, $v]);
    }
}
