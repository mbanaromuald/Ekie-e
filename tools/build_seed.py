# Génère database/seed.sql (données de base) et database/demo.sql (données d'exemple)
from babel import Locale
from babel.numbers import get_territory_currencies
import json, random
random.seed(7)
def q(s):
    if s is None: return 'NULL'
    return "'" + str(s).replace('\\','\\\\').replace("'","\\'").replace('\n','\\n').replace('\r','') + "'"
DIAL={'DZ':'213','AO':'244','BJ':'229','BW':'267','BF':'226','BI':'257','CV':'238','CM':'237','CF':'236','TD':'235','KM':'269','CG':'242','CD':'243','CI':'225','DJ':'253','EG':'20','GQ':'240','ER':'291','SZ':'268','ET':'251','GA':'241','GM':'220','GH':'233','GN':'224','GW':'245','KE':'254','LS':'266','LR':'231','LY':'218','MG':'261','MW':'265','ML':'223','MR':'222','MU':'230','MA':'212','MZ':'258','NA':'264','NE':'227','NG':'234','RW':'250','ST':'239','SN':'221','SC':'248','SL':'232','SO':'252','ZA':'27','SS':'211','SD':'249','TZ':'255','TG':'228','TN':'216','UG':'256','ZM':'260','ZW':'263'}
CITIES={'DZ':'Alger,Oran,Constantine','AO':'Luanda,Huambo,Lobito','BJ':'Cotonou,Porto-Novo,Parakou','BW':'Gaborone,Francistown,Maun','BF':'Ouagadougou,Bobo-Dioulasso,Koudougou','BI':'Gitega,Bujumbura,Ngozi','CV':'Praia,Mindelo,Assomada','CF':'Bangui,Bimbo,Berbérati','TD':"N'Djamena,Moundou,Sarh",'KM':'Moroni,Mutsamudu,Fomboni','CG':'Brazzaville,Pointe-Noire,Dolisie','CD':'Kinshasa,Lubumbashi,Mbuji-Mayi','CI':'Abidjan,Yamoussoukro,Bouaké','DJ':'Djibouti,Ali Sabieh,Tadjourah','EG':'Cairo,Alexandria,Giza','GQ':'Malabo,Bata,Ebebiyin','ER':'Asmara,Keren,Massawa','SZ':'Mbabane,Manzini,Lobamba','ET':'Addis Ababa,Dire Dawa,Mekelle','GA':'Libreville,Port-Gentil,Franceville','GM':'Banjul,Serekunda,Brikama','GH':'Accra,Kumasi,Tamale','GN':'Conakry,Kankan,Nzérékoré','GW':'Bissau,Bafatá,Gabú','KE':'Nairobi,Mombasa,Kisumu','LS':'Maseru,Teyateyaneng,Mafeteng','LR':'Monrovia,Gbarnga,Buchanan','LY':'Tripoli,Benghazi,Misrata','MG':'Antananarivo,Toamasina,Antsirabe','MW':'Lilongwe,Blantyre,Mzuzu','ML':'Bamako,Sikasso,Ségou','MR':'Nouakchott,Nouadhibou,Kiffa','MU':'Port Louis,Curepipe,Vacoas','MA':'Rabat,Casablanca,Marrakech','MZ':'Maputo,Beira,Nampula','NA':'Windhoek,Walvis Bay,Swakopmund','NE':'Niamey,Zinder,Maradi','NG':'Abuja,Lagos,Kano','RW':'Kigali,Butare,Gisenyi','ST':'São Tomé,Santo António,Neves','SN':'Dakar,Thiès,Saint-Louis','SC':'Victoria,Anse Boileau,Beau Vallon','SL':'Freetown,Bo,Kenema','SO':'Mogadishu,Hargeisa,Kismayo','ZA':'Pretoria,Johannesburg,Cape Town','SS':'Juba,Wau,Malakal','SD':'Khartoum,Omdurman,Port Sudan','TZ':'Dodoma,Dar es Salaam,Arusha','TG':'Lomé,Sokodé,Kara','TN':'Tunis,Sfax,Sousse','UG':'Kampala,Gulu,Mbarara','ZM':'Lusaka,Kitwe,Ndola','ZW':'Harare,Bulawayo,Mutare'}
CM76="Douala,Yaoundé,Garoua,Bamenda,Bafoussam,Maroua,Nkongsamba,Ngaoundéré,Bertoua,Loum,Kumba,Edéa,Kumbo,Foumban,Mbouda,Dschang,Limbé,Ebolowa,Kousséri,Guider,Meiganga,Yagoua,Mbalmayo,Bafang,Tiko,Bafia,Wum,Kribi,Buea,Sangmélima,Foumbot,Bangangté,Batouri,Banyo,Nkambé,Bali,Mbanga,Mokolo,Melong,Manjo,Garoua-Boulaï,Mora,Kaélé,Tibati,Ndop,Akonolinga,Eséka,Mamfé,Obala,Muyuka,Nanga-Eboko,Abong-Mbang,Fundong,Nkoteng,Fontem,Mbandjock,Touboro,Ngaoundal,Yokadouma,Pitoa,Tombel,Kékem,Magba,Bélabo,Tonga,Maga,Koutaba,Blangoua,Guidiguis,Bogo,Batibo,Yabassi,Figuil,Makénéné,Gazawa,Tcholliré"
CITIES['CM']=CM76
assert len(CM76.split(','))==76 and len(CITIES)==54 and len(DIAL)==54, (len(CITIES),len(DIAL))
L={k:Locale(k) for k in ('fr','en','pt','es')}
out=['SET NAMES utf8mb4;','SET FOREIGN_KEY_CHECKS=0;']
for iso in sorted(DIAL, key=lambda i: L['en'].territories[i]):
    cur=get_territory_currencies(iso, tender=True)
    cur=cur[0] if cur else 'XAF'
    out.append("INSERT IGNORE INTO countries (iso,name_fr,name_en,name_pt,name_es,dial,currency) VALUES (%s,%s,%s,%s,%s,%s,%s);"%(q(iso),*[q(L[k].territories[iso]) for k in ('fr','en','pt','es')],q(DIAL[iso]),q(cur)))
for iso,cs in CITIES.items():
    for c in cs.split(','):
        out.append("INSERT IGNORE INTO cities (country_id,name) SELECT id,%s FROM countries WHERE iso=%s;"%(q(c),q(iso)))
CATS=[
('batiment','🏗️',['Bâtiment','Construction','Construção','Construcción'],[
 ('menuisier','Menuisier|Carpenter|Marceneiro|Carpintero'),('manoeuvre','Manœuvre|Labourer|Servente de obra|Peón de obra'),('topographe','Topographe|Topographer|Topógrafo|Topógrafo'),('geometre','Géomètre|Land surveyor|Agrimensor|Agrimensor'),
 ('carreleur','Carreleur|Tiler|Ladrilhador|Solador'),('marbrier','Marbrier|Marble worker|Marmorista|Marmolista'),('menuisier-alu','Menuisier aluminium|Aluminium joiner|Serralheiro de alumínio|Carpintero de aluminio'),('charpentier','Charpentier|Roofing carpenter|Carpinteiro de telhados|Carpintero de armaduras'),
 ('etancheiste','Étanchéiste|Waterproofing specialist|Impermeabilizador|Impermeabilizador'),('plombier','Plombier|Plumber|Canalizador|Fontanero'),('forgeron','Forgeron|Blacksmith|Ferreiro|Herrero'),('peintre','Peintre en bâtiment|House painter|Pintor de construção|Pintor de obras'),
 ('tolier','Tôlier|Sheet-metal worker|Funileiro|Chapista'),('sablonnier','Sablonnier|Sand extractor|Extrator de areia|Extractor de arena'),('puisatier','Puisatier (puits et fosses)|Well and pit digger|Poceiro|Pocero'),('defricheur','Défricheur|Land clearer|Desbravador|Desbrozador'),
 ('vitrier','Vitrier|Glazier|Vidraceiro|Vidriero'),('livreur-sable','Livreur de sable et gravier|Sand and gravel deliverer|Entregador de areia e brita|Repartidor de arena y grava')]),
('artisanat','🏺',['Artisanat','Crafts','Artesanato','Artesanía'],[
 ('potier','Potier|Potter|Oleiro|Alfarero'),('sculpteur','Sculpteur|Sculptor|Escultor|Escultor'),('vannier','Vannier|Basket weaver|Cesteiro|Cestero'),('bijoutier','Bijoutier|Jeweller|Joalheiro|Joyero'),
 ('maroquinier','Maroquinier|Leather worker|Marroquineiro|Marroquinero'),('cordonnier','Cordonnier|Shoemaker|Sapateiro|Zapatero'),('decorateur','Décorateur|Decorator|Decorador|Decorador')]),
('transport','🚚',['Transports','Transport','Transportes','Transporte'],[
 ('chauffeur','Chauffeur|Driver|Motorista|Conductor'),('chauffeur-moto','Chauffeur de moto|Motorbike rider|Mototaxista|Mototaxista'),('convoyeur','Convoyeur|Vehicle convoy driver|Condutor de comboio|Convoyador'),('coursier','Coursier|Courier|Estafeta|Mensajero')]),
('entretien','🧹',['Entretien et assainissement','Cleaning and sanitation','Limpeza e saneamento','Limpieza y saneamiento'],[
 ('menagere','Ménagère|Housekeeper|Empregada doméstica|Empleada doméstica'),('baby-sitter','Baby-sitter|Babysitter|Babá|Niñera'),('vidangeur','Vidangeur de fosse|Septic tank emptier|Limpa-fossas|Limpiafosas'),('jardinier','Jardinier|Gardener|Jardineiro|Jardinero'),
 ('tondeur','Tondeur|Lawn mower|Cortador de relva|Cortacésped'),('defricheur-entretien','Défricheur (entretien)|Brush clearer|Desmatador|Desbrozador de maleza'),('demenageur','Déménageur|Mover|Mudanças|Mozo de mudanzas')]),
('restauration','🍳',['Restauration','Food and catering','Restauração','Restauración'],[
 ('cuisinier-domicile','Cuisinier à domicile|Home cook|Cozinheiro ao domicílio|Cocinero a domicilio'),('cuisinier-fastfood','Cuisinier de fast-food|Fast-food cook|Cozinheiro de fast-food|Cocinero de comida rápida'),('traiteur','Traiteur|Caterer|Fornecedor de eventos|Servicio de catering'),
 ('glacier','Glacier|Ice-cream maker|Gelateiro|Heladero'),('boulanger','Boulanger|Baker|Padeiro|Panadero'),('patissier','Pâtissier|Pastry chef|Pasteleiro|Pastelero')]),
('beaute','💇',['Beauté','Beauty','Beleza','Belleza'],[
 ('coiffeur','Coiffeur|Hairdresser (male)|Cabeleireiro|Peluquero'),('coiffeuse','Coiffeuse|Hairdresser (female)|Cabeleireira|Peluquera'),('maquilleur','Maquilleur / maquilleuse|Make-up artist|Maquilhador(a)|Maquillador(a)'),
 ('estheticienne','Esthéticienne|Beautician|Esteticista|Esteticista'),('proth-ongles','Prothésiste ongulaire|Nail technician|Técnica de unhas|Técnica de uñas'),('masseur','Masseur / masseuse|Masseur / masseuse|Massagista|Masajista')]),
('depannage','🔧',["Dépannage d'appareils",'Appliance repair','Reparação de aparelhos','Reparación de aparatos'],[
 ('rep-telephone','Réparateur de téléphone|Phone repairer|Reparador de telemóveis|Reparador de teléfonos'),('rep-pc','Réparateur de PC|PC repairer|Reparador de computadores|Reparador de ordenadores'),('rep-plasma','Réparateur d’écran plasma|Plasma TV repairer|Reparador de TV plasma|Reparador de televisores de plasma'),
 ('rep-frigo','Réparateur de frigo|Fridge repairer|Reparador de frigoríficos|Reparador de neveras'),('rep-congelateur','Réparateur de congélateur|Freezer repairer|Reparador de arcas congeladoras|Reparador de congeladores')]),
('mecanique','🛠️',['Mécanique','Mechanics','Mecânica','Mecánica'],[
 ('meca-moto','Mécanicien moto|Motorbike mechanic|Mecânico de motas|Mecánico de motos'),('meca-voiture','Mécanicien automobile|Car mechanic|Mecânico automóvel|Mecánico de automóviles'),('meca-engins','Mécanicien d’engins|Heavy-machinery mechanic|Mecânico de máquinas pesadas|Mecánico de maquinaria pesada'),
 ('meca-camion','Mécanicien camion|Truck mechanic|Mecânico de camiões|Mecánico de camiones'),('meca-groupe','Mécanicien groupe électrogène|Generator mechanic|Mecânico de geradores|Mecánico de grupos electrógenos')]),
('securite','🛡️',['Sécurité','Security','Segurança','Seguridad'],[
 ('garde-corps','Garde du corps|Bodyguard|Guarda-costas|Guardaespaldas'),('agent-securite','Agent de sécurité|Security guard|Agente de segurança|Agente de seguridad')])]
for i,(slug,icon,names,profs) in enumerate(CATS,1):
    out.append("INSERT IGNORE INTO categories (slug,icon,sort,name_fr,name_en,name_pt,name_es) VALUES (%s,%s,%d,%s,%s,%s,%s);"%(q(slug),q(icon),i,*[q(n) for n in names]))
    for ps,tr in profs:
        n=tr.split('|'); assert len(n)==4,ps
        out.append("INSERT IGNORE INTO professions (category_id,slug,name_fr,name_en,name_pt,name_es) SELECT id,%s,%s,%s,%s,%s FROM categories WHERE slug=%s;"%(q(ps),*[q(x) for x in n],q(slug)))
PLANS=[('sos','SOS',0,0),('easy','Easy',2,1000),('donman','Don Man',5,3000),('bris','Bris',10,5000),('kapo','Kapo',25,10000),('tete','Tété',50,15000),('boss','Boss',76,20000)]
for i,(c,n,l,p) in enumerate(PLANS):
    out.append("INSERT IGNORE INTO plans (code,name,cities_limit,price,sort) VALUES (%s,%s,%d,%d,%d);"%(q(c),q(n),l,p,i))
for k,v in {'site_name':'Ekié-e','support_phone':'+237600000000','sub_days':'30','sms_driver':'log','sms_http_url':'','sms_http_body':'to={to}&message={message}','sms_http_auth':'','pilot_target_per_city':'50'}.items():
    out.append("INSERT IGNORE INTO settings (k,v) VALUES (%s,%s);"%(q(k),q(v)))
out.append('SET FOREIGN_KEY_CHECKS=1;')
open('database/seed.sql','w',encoding='utf-8').write('\n'.join(out)+'\n')

# ---------- DEMO ----------
def city(iso,name): return "(SELECT c.id FROM cities c JOIN countries k ON k.id=c.country_id WHERE k.iso=%s AND c.name=%s LIMIT 1)"%(q(iso),q(name))
def ctry(iso): return "(SELECT id FROM countries WHERE iso=%s)"%q(iso)
def prof(slug): return "(SELECT id FROM professions WHERE slug=%s)"%q(slug)
def plan(code): return "(SELECT id FROM plans WHERE code=%s)"%q(code)
D=['SET NAMES utf8mb4;']
H='{{DEMO_HASH}}'
D.append("INSERT IGNORE INTO users (id,role,first_name,last_name,email,phone,password_hash,country_id,city_id,nationality,lang,is_demo,created_at) VALUES (90,'agent','Aïcha','Ngono','agent@ekiee.demo','237600000090',%s,%s,%s,'CM','fr',1,NOW());"%(q(H),ctry('CM'),city('CM','Yaoundé')))
for uid,(f,l,iso,c,lg) in zip((91,92,93),[('Marie','Tchoumi','CM','Douala','fr'),('Kwame','Boateng','GH','Accra','en'),('Ana','Ferreira','AO','Luanda','pt')]):
    D.append("INSERT IGNORE INTO users (id,role,first_name,last_name,email,phone,password_hash,country_id,city_id,nationality,lang,is_demo,created_at) VALUES (%d,'client',%s,%s,%s,%s,%s,%s,%s,%s,%s,1,NOW());"%(uid,q(f),q(l),q('client%d@ekiee.demo'%(uid-90)),q('2376000000%d'%uid),q(H),ctry(iso),city(iso,c),q(iso),q(lg)))
P=[ # first,last,slug,iso,city,headline,bio,years,jobs,rating,reviews,plan,extra cities
('Jean-Paul','Mbarga','plombier','CM','Douala',"Plomberie sanitaire et dépannage 7j/7","Installation, fuites, chauffe-eau. Intervention rapide à Douala et environs. Devis gratuit.",12,64,4.8,41,'tete',['Edéa','Limbé','Kribi']),
('Estelle','Nkeng','coiffeuse','CM','Yaoundé',"Tresses, tissages et coiffures de mariage","Je me déplace à domicile. Spécialiste des tresses africaines et des coiffures de cérémonie.",8,52,4.9,38,'bris',['Mbalmayo','Obala']),
('Pierre','Essomba','menuisier','CM','Bafoussam',"Menuiserie bois : meubles et charpentes","Fabrication de meubles sur mesure, portes, cuisines. Travail soigné, livraison incluse.",15,31,4.6,22,'kapo',['Dschang','Mbouda','Bafang']),
('Fatou','Diallo','traiteur','SN','Dakar',"Traiteur pour mariages et baptêmes","Thieboudienne, yassa, buffets complets pour 20 à 500 personnes. Réservation une semaine à l'avance.",10,47,4.9,35,'donman',['Thiès']),
('Moussa','Koné','meca-moto','CI','Abidjan',"Mécanicien moto, toutes marques","Entretien, vidange, freins, électricité. Garage à Yopougon, déplacement possible.",9,88,4.7,60,'kapo',['Bouaké','Yamoussoukro']),
('Chinedu','Okafor','rep-telephone','NG','Lagos',"Phone and laptop repair, same day","Screen replacement, battery, water damage. Genuine parts and 3-month warranty.",7,120,4.8,77,'bris',['Abuja','Kano']),
('Akosua','Mensah','estheticienne','GH','Accra',"Facials, waxing and bridal make-up","Home visits across Accra. Natural products and careful hygiene.",6,29,4.7,19,'donman',['Kumasi']),
('Joaquim','Santos','carreleur','AO','Luanda',"Ladrilhador com 14 anos de experiência","Pavimentos, casas de banho e fachadas. Acabamento limpo e prazos cumpridos.",14,41,4.6,27,'bris',['Huambo']),
('Marta','Mondlane','pasteleira' if False else 'patissier','MZ','Maputo',"Bolos de casamento e aniversário","Bolos personalizados, doces e salgados para festas. Encomendas com 3 dias de antecedência.",5,23,4.8,17,'easy',[]),
('Carlos','Obiang','chauffeur','GQ','Malabo',"Conductor profesional para empresas y turistas","Traslados al aeropuerto, viajes por la isla y servicio con chófer. Coche climatizado.",11,36,4.5,24,'donman',['Bata']),
('Wanjiru','Kamau','menagere','KE','Nairobi',"Reliable housekeeping and childcare","Cleaning, laundry and cooking. References available on request.",8,44,4.9,31,'easy',['Mombasa']),
('Youssef','El Amrani','peintre','MA','Casablanca',"Peinture et décoration intérieure","Peinture, enduit, finitions décoratives. Chantiers propres et délais respectés.",13,39,4.7,26,'bris',['Rabat','Marrakech']),
('Désiré','Kabongo','topographe','CD','Kinshasa',"Topographe : bornage et plans","Levés topographiques, bornage, implantation de chantier. Matériel GPS de précision.",10,18,4.5,12,'donman',['Lubumbashi']),
('Aminata','Traoré','cuisinier-domicile','ML','Bamako',"Cuisinière à domicile et petits événements","Plats maliens et cuisine du monde, courses incluses sur demande.",9,33,4.8,21,'easy',['Ségou']),
('Samuel','Eto’o','agent-securite','CM','Douala',"Agent de sécurité qualifié","Gardiennage de chantiers, résidences et événements. Disponible de nuit.",6,15,4.4,9,'donman',['Yaoundé']),
('Grace','Nambooze','sculpteur','UG','Kampala',"Wood sculptor and craft maker","Custom carvings, masks and statues using sustainably sourced wood.",16,26,4.9,18,'easy',[]),
('Ibrahim','Moussa','vidangeur','NE','Niamey',"Vidange de fosses septiques","Service rapide, matériel adapté, tarifs clairs avant intervention.",8,28,4.3,11,'sos',[]),
('Bertrand','Fotso','rep-frigo','CM','Bafoussam',"Frigos et congélateurs : dépannage rapide","Diagnostic gratuit, pièces d'origine. Je me déplace dans toute la ville.",11,57,4.7,33,'sos',[]),
('Naledi','Dlamini','coiffeur','ZA','Johannesburg',"Barber and styling studio","Fades, braids and grooming. Walk-ins welcome in Soweto and the city centre.",7,61,4.8,44,'bris',['Pretoria']),
('Abdoulaye','Sow','chauffeur-moto','SN','Dakar',"Moto-taxi et coursier express","Courses rapides dans Dakar, livraison de colis le jour même.",4,210,4.6,52,'easy',['Thiès']),
('Rose','Mukamana','jardinier','RW','Kigali',"Jardinage, pelouses et haies","Création et entretien de jardins. Plantes locales et arrosage économe.",9,22,4.7,14,'easy',[]),
('Hassan','Ben Salah','rep-pc','TN','Tunis',"Dépannage PC et réseaux","Formatage, récupération de données, installation de réseaux pour petits bureaux.",10,73,4.8,49,'kapo',['Sfax','Sousse']),
('Thandiwe','Moyo','maquilleur','ZW','Harare',"Make-up artist for weddings and shoots","Bridal and event make-up, trial sessions available.",5,19,4.7,13,'easy',[]),
('Paulo','Dias','electricista' if False else 'forgeron','AO','Luanda',"Serralharia e portões em ferro","Portões, grades e estruturas metálicas por medida.",12,34,4.6,20,'sos',[]),
]
works={'batiment':[1,2,3],'beaute':[4,5],'default':[6,7,8]}
for i,(f,l,sl,iso,c,hl,bio,yrs,jobs,rat,rev,pl,extra) in enumerate(P):
    uid=101+i; pid=1+i
    sms = 1 if sl in ('vidangeur','forgeron') else 0
    ph = q('2376001%05d'%uid) if iso=='CM' else q('%s6001%05d'%(DIAL[iso],uid))
    lang={'AO':'pt','MZ':'pt','GQ':'es','NG':'en','GH':'en','KE':'en','UG':'en','ZA':'en','ZW':'en'}.get(iso,'fr')
    D.append("INSERT IGNORE INTO users (id,role,first_name,last_name,email,phone,password_hash,country_id,city_id,nationality,lang,sms_only,is_demo,created_at) VALUES (%d,'pro',%s,%s,%s,%s,%s,%s,%s,%s,%s,%d,1,NOW());"%(uid,q(f),q(l),'NULL' if sms else q('pro%d@ekiee.demo'%(i+1)),ph,q(H),ctry(iso),city(iso,c),q(iso),q(lang),sms))
    stars=sum(jobs>=t for t in (1,5,15,30,60))
    D.append("INSERT IGNORE INTO profiles (id,user_id,profession_id,country_id,city_id,headline,bio,years_exp,verified,jobs_done,rating_avg,reviews_count,stars,views,is_demo,created_at) VALUES (%d,%d,%s,%s,%s,%s,%s,%d,%d,%d,%s,%d,%d,%d,1,NOW());"%(pid,uid,prof(sl),ctry(iso),city(iso,c),q(hl),q(bio),yrs,1 if rat>=4.6 else 0,jobs,rat,rev,stars,random.randint(80,900)))
    for k in range(3 if i%2==0 else 2):
        n=9 if sl=='peintre' else (i+k*3)%8+1
        D.append("INSERT INTO profile_media (profile_id,type,path,caption,created_at) VALUES (%d,'image',%s,%s,NOW());"%(pid,q('assets/demo/work-%d.svg'%n),q(['Réalisation récente','Avant / après','Chantier terminé'][k])))
    if pl!='sos':
        D.append("INSERT INTO subscriptions (user_id,plan_id,source,status,starts_at,ends_at,created_at) VALUES (%d,%s,'free','active',NOW(),DATE_ADD(NOW(),INTERVAL 365 DAY),NOW());"%(uid,plan(pl)))
        for cc in [c]+extra:
            D.append("INSERT IGNORE INTO subscription_cities (subscription_id,city_id) VALUES ((SELECT MAX(id) FROM subscriptions WHERE user_id=%d),%s);"%(uid,city(iso,cc)))
# conversation demo
D.append("INSERT INTO conversations (id,type,owner_id,pro_user_id,city_id,agreement,owner_signed_name,owner_signed_at,pro_signed_name,pro_signed_at,last_message_at,created_at) VALUES (1,'direct',91,101,%s,'waiver','Marie Tchoumi',NOW(),'Jean-Paul Mbarga',NOW(),NOW(),NOW());"%city('CM','Douala'))
for s,b in [(91,"Bonjour, j'ai une fuite sous mon évier à Bonamoussadi. Vous pouvez passer demain matin ?"),(101,"Bonjour Marie ! Oui, je peux passer à 9h. Pouvez-vous m'envoyer une photo de la fuite ?"),(91,"Parfait, à demain alors. Merci !")]:
    D.append("INSERT INTO messages (conversation_id,sender_id,body,created_at) VALUES (1,%d,%s,NOW());"%(s,q(b)))
D.append("INSERT IGNORE INTO reviews (profile_id,client_id,conversation_id,rating,comment,created_at) VALUES (1,91,1,5,'Travail propre et rapide, je recommande.',NOW());")
D.append("INSERT INTO notifications (user_id,type,title,body,link,created_at) VALUES (118,'lead','Un client vous cherche à Bafoussam','Abonnez-vous à l’offre Easy pour entrer en contact avec lui.','/pro/subscribe',NOW());")
D.append("INSERT INTO conversations (id,type,owner_id,city_id,agreement,last_message_at,created_at) VALUES (2,'team',92,%s,'waiver',NOW(),NOW());"%city('GH','Accra'))
D.append("INSERT INTO messages (conversation_id,sender_id,body,created_at) VALUES (2,92,'Hello team, how do I find a good electrician in Kumasi?',NOW());")
for d in range(14):
    for k in range(random.randint(2,9)):
        pid=random.randint(1,24); cl=random.choice((91,92,93))
        D.append("INSERT INTO leads (profile_id,client_id,city_id,locked,created_at) VALUES (%d,%d,(SELECT city_id FROM profiles WHERE id=%d),0,DATE_SUB(NOW(),INTERVAL %d DAY));"%(pid,cl,pid,d))
open('database/demo.sql','w',encoding='utf-8').write('\n'.join(D)+'\n')
print(len(out),len(D))
