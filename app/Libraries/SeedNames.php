<?php

namespace App\Libraries;

/** Noms arabes et émojis des catégories, métiers et pays fournis d'origine (utilisés par la migration automatique). */
class SeedNames
{
    public const CATEGORIES = [
        'batiment' => 'البناء', 'culture' => 'الثقافة', 'transport' => 'النقل', 'entretien' => 'التنظيف والصرف الصحي',
        'restauration' => 'المطاعم وتقديم الطعام', 'beaute' => 'التجميل', 'depannage' => 'إصلاح الأجهزة', 'mecanique' => 'الميكانيك', 'securite' => 'الأمن',
    ];

    /** slug => nom arabe (les émojis d'origine sont gérés par prof_icon()) */
    public const PROFESSIONS = [
        'menuisier' => 'نجّار', 'manoeuvre' => 'عامل بناء', 'topographe' => 'مساح طبوغرافي', 'geometre' => 'مهندس مساح',
        'carreleur' => 'فنّي تبليط', 'marbrier' => 'عامل رخام', 'menuisier-alu' => 'نجّار ألمنيوم', 'charpentier' => 'نجّار أسقف',
        'etancheiste' => 'فنّي عزل مائي', 'plombier' => 'سبّاك', 'forgeron' => 'حدّاد', 'peintre' => 'دهّان مباني',
        'tolier' => 'سمكري صفائح معدنية', 'sablonnier' => 'مستخرج الرمل', 'puisatier' => 'حافر آبار وحفر', 'defricheur' => 'مُزيل الأحراش وتمهيد الأراضي',
        'vitrier' => 'زجّاج', 'livreur-sable' => 'موصّل الرمل والحصى',
        'potier' => 'خزّاف', 'sculpteur' => 'نحّات', 'vannier' => 'صانع سلال', 'bijoutier' => 'صائغ',
        'maroquinier' => 'صانع مصنوعات جلدية', 'cordonnier' => 'إسكافي', 'decorateur' => 'مصمّم ديكور',
        'chauffeur' => 'سائق', 'chauffeur-moto' => 'سائق دراجة نارية', 'convoyeur' => 'سائق مرافق للمركبات', 'coursier' => 'مندوب توصيل',
        'menagere' => 'عاملة منزلية', 'baby-sitter' => 'مربّية أطفال', 'vidangeur' => 'مُفرّغ الحفر الصحية', 'jardinier' => 'بستاني',
        'tondeur' => 'جزّاز عشب', 'defricheur-entretien' => 'مُزيل أحراش (صيانة)', 'demenageur' => 'عامل نقل أثاث',
        'cuisinier-domicile' => 'طاهٍ منزلي', 'cuisinier-fastfood' => 'طاهي وجبات سريعة', 'traiteur' => 'متعهّد حفلات', 'glacier' => 'صانع مثلّجات',
        'boulanger' => 'خبّاز', 'patissier' => 'حلواني',
        'coiffeur' => 'حلّاق', 'coiffeuse' => 'مصفّفة شعر', 'maquilleur' => 'خبير / خبيرة مكياج', 'estheticienne' => 'أخصائية تجميل',
        'proth-ongles' => 'فنّية أظافر', 'masseur' => 'مدلّك / مدلّكة',
        'rep-telephone' => 'مصلّح هواتف', 'rep-pc' => 'مصلّح حواسيب', 'rep-plasma' => 'مصلّح شاشات بلازما', 'rep-frigo' => 'مصلّح ثلاجات',
        'rep-congelateur' => 'مصلّح مجمّدات',
        'meca-moto' => 'ميكانيكي دراجات نارية', 'meca-voiture' => 'ميكانيكي سيارات', 'meca-engins' => 'ميكانيكي آليات ثقيلة',
        'meca-camion' => 'ميكانيكي شاحنات', 'meca-groupe' => 'ميكانيكي مولّدات كهربائية',
        'garde-corps' => 'حارس شخصي', 'agent-securite' => 'عون أمن',
    ];

    public const COUNTRIES = [
        'DZ' => 'الجزائر', 'AO' => 'أنغولا', 'BJ' => 'بنين', 'BW' => 'بوتسوانا', 'BF' => 'بوركينا فاسو', 'BI' => 'بوروندي', 'CM' => 'الكاميرون', 'CV' => 'الرأس الأخضر',
        'CF' => 'جمهورية أفريقيا الوسطى', 'TD' => 'تشاد', 'KM' => 'جزر القمر', 'CG' => 'الكونغو - برازافيل', 'CD' => 'الكونغو - كينشاسا', 'CI' => 'كوت ديفوار', 'DJ' => 'جيبوتي',
        'EG' => 'مصر', 'GQ' => 'غينيا الاستوائية', 'ER' => 'إريتريا', 'SZ' => 'إسواتيني', 'ET' => 'إثيوبيا', 'GA' => 'الغابون', 'GM' => 'غامبيا', 'GH' => 'غانا', 'GN' => 'غينيا',
        'GW' => 'غينيا بيساو', 'KE' => 'كينيا', 'LS' => 'ليسوتو', 'LR' => 'ليبيريا', 'LY' => 'ليبيا', 'MG' => 'مدغشقر', 'MW' => 'مالاوي', 'ML' => 'مالي', 'MR' => 'موريتانيا',
        'MU' => 'موريشيوس', 'MA' => 'المغرب', 'MZ' => 'موزمبيق', 'NA' => 'ناميبيا', 'NE' => 'النيجر', 'NG' => 'نيجيريا', 'RW' => 'رواندا', 'SN' => 'السنغال', 'SC' => 'سيشل',
        'SL' => 'سيراليون', 'SO' => 'الصومال', 'ZA' => 'جنوب أفريقيا', 'SS' => 'جنوب السودان', 'SD' => 'السودان', 'ST' => 'ساو تومي وبرينسيبي', 'TZ' => 'تنزانيا', 'TG' => 'توغو',
        'TN' => 'تونس', 'UG' => 'أوغندا', 'ZM' => 'زامبيا', 'ZW' => 'زيمبابوي',
    ];

    /** Noms malgaches des catégories, métiers et pays d'origine (migration v8). Première traduction : à faire relire. */
    public const CATEGORIES_MG = [
        'batiment' => 'Fanorenana', 'culture' => 'Kolontsaina', 'transport' => 'Fitaterana', 'entretien' => 'Fikarakarana sy fanadiovana',
        'restauration' => 'Sakafo sy fandraisana vahiny', 'beaute' => 'Hatsarana', 'depannage' => 'Fanamboarana fitaovana', 'mecanique' => 'Mekanika', 'securite' => 'Fiarovana',
    ];

    public const PROFESSIONS_MG = [
        'menuisier' => 'Mpandrafitra', 'manoeuvre' => 'Mpiasa an-tanana', 'topographe' => 'Mpandrefy tany (topografy)', 'geometre' => 'Mpandrefy tany (jeometra)',
        'carreleur' => 'Mpametraka taila', 'marbrier' => 'Mpiasa vato marbra', 'menuisier-alu' => 'Mpandrafitra aliminioma', 'charpentier' => 'Mpandrafitra tafo',
        'etancheiste' => 'Mpanakana rano', 'plombier' => 'Mpandrafitra rano', 'forgeron' => 'Mpanefy', 'peintre' => 'Mpandoko trano',
        'tolier' => 'Mpanamboatra tôly', 'sablonnier' => 'Mpaka fasika', 'puisatier' => 'Mpihady lavaka fantsakana', 'defricheur' => 'Mpanadio tany',
        'vitrier' => 'Mpametraka fitaratra', 'livreur-sable' => 'Mpaterina fasika sy vato',
        'potier' => 'Mpanefy tanimanga', 'sculpteur' => 'Mpanao sokitra', 'vannier' => 'Mpandrary', 'bijoutier' => 'Mpanefy firavaka',
        'maroquinier' => 'Mpanao entana hoditra', 'cordonnier' => 'Mpanamboatra kiraro', 'decorateur' => 'Mpandravaka',
        'chauffeur' => 'Mpamily', 'chauffeur-moto' => 'Mpamily moto', 'convoyeur' => 'Mpitondra entana', 'coursier' => 'Mpitondra hafatra sy entana',
        'menagere' => 'Mpikarakara tokantrano', 'baby-sitter' => 'Mpitaiza zaza', 'vidangeur' => 'Mpanadio lavaka fako', 'jardinier' => 'Mpikarakara zaridaina',
        'tondeur' => 'Mpanety ahitra', 'defricheur-entretien' => 'Mpanadio tany (fikojakojana)', 'demenageur' => 'Mpanova trano',
        'cuisinier-domicile' => 'Mpahandro an-trano', 'cuisinier-fastfood' => 'Mpahandro sakafo haingana', 'traiteur' => 'Mpamatsy sakafo',
        'glacier' => 'Mpanao gilasy', 'boulanger' => 'Mpanao mofo', 'patissier' => 'Mpanao mofomamy',
        'coiffeur' => 'Mpanety volo', 'coiffeuse' => 'Mpanao volo', 'maquilleur' => 'Mpanao makiazy', 'estheticienne' => 'Mpikarakara hatsarana',
        'proth-ongles' => 'Mpikarakara hoho', 'masseur' => 'Mpanotra',
        'rep-telephone' => 'Mpanamboatra finday', 'rep-pc' => 'Mpanamboatra solosaina', 'rep-plasma' => 'Mpanamboatra efijery plasma',
        'rep-frigo' => 'Mpanamboatra vata fampangatsiahana', 'rep-congelateur' => 'Mpanamboatra vata fanamafisana',
        'meca-moto' => 'Mekanisiana moto', 'meca-voiture' => 'Mekanisiana fiara', 'meca-engins' => 'Mekanisiana milina lehibe',
        'meca-camion' => 'Mekanisiana kamiao', 'meca-groupe' => 'Mekanisiana mpamokatra herinaratra',
        'garde-corps' => 'Mpiambina olona', 'agent-securite' => 'Mpiambina',
    ];

    /** Seuls les pays dont le nom malgache est d'usage courant ; les autres gardent le nom français. */
    public const COUNTRIES_MG = [
        'MG' => 'Madagasikara', 'CM' => 'Kamerona', 'KM' => 'Kômaoro', 'MU' => 'Maorisy', 'ZA' => 'Afrika Atsimo', 'EG' => 'Ejipta', 'MA' => 'Marôka', 'SC' => 'Seyshela', 'MZ' => 'Mozambika',
    ];
}
