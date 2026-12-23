/* Ekié-e — sélecteur d'émojis pour les métiers : grande palette par thèmes + suggestions automatiques d'après le nom saisi. */
(() => {
  'use strict';
  const D = {
    work: ['💼', `🛠️ outil outils tools reparation repair depannage
🔧 cle wrench mecanique mecanicien plombier
🔨 marteau hammer forgeron blacksmith
⚒️ marteau pioche forge forgeron
🪓 hache axe bucheron
⛏️ pioche pick mine puits puisatier carriere sable sablonnier
🪚 scie saw menuisier carpenter bois wood charpentier
🪛 tournevis screwdriver
🔩 boulon vis tole tolier bolt metal
⚙️ engrenage gear mecanique mecanicien
🧰 caisse outils toolbox
🪜 echelle ladder
🔑 cle key serrurier locksmith
🔒 cadenas lock securite
🧵 fil thread couture couturier tailor
🪡 aiguille needle couture couturiere
🧶 laine yarn tricot
✂️ ciseaux scissors coiffeur coiffeuse coupe
📏 regle ruler geometre
📐 equerre triangle topographe topographer
🧮 boulier abacus comptable accountant
📋 presse-papiers clipboard
💼 mallette briefcase business affaires
🗂️ classeur secretaire
📊 graphique stats analyse
🧾 recu receipt comptable facture
💰 argent money
💵 billet cash
🏦 banque bank
⚖️ balance justice avocat lawyer juriste
👷 ouvrier worker chantier manoeuvre macon
👷‍♀️ ouvriere workwoman chantier
🧑‍🔧 mecanicien mechanic
👨‍🔧 mecanicien mechanic homme
👩‍🔧 mecanicienne mechanic femme
🧑‍🏭 ouvrier usine factory
🧑‍🌾 agriculteur farmer cultivateur
👩‍🌾 agricultrice farmer
🧑‍🍳 cuisinier chef cook
👩‍🍳 cuisiniere cook
🧑‍🏫 enseignant teacher professeur repetiteur
🧑‍⚕️ medecin doctor
👩‍⚕️ infirmiere nurse
🧑‍🚒 pompier firefighter
👮 policier police agent
💂 garde guard
🕵️ detective enquete
🧑‍💻 informaticien developpeur developer
🧑‍🎤 chanteur singer artiste
🧑‍🎨 artiste peintre artist
🧑‍✈️ pilote pilot
🧑‍⚖️ juge judge`],
    build: ['🏗️', `🏠 maison house
🏡 villa maison jardin
🏢 immeuble building
🏗️ chantier construction grue batiment
🏭 usine factory
🏚️ renovation ruine
🛖 case hut
🧱 brique brick mur macon carreleur tiler carrelage
🪨 pierre rock stone marbre marbrier
🪟 fenetre window vitrier aluminium glass
🪞 miroir mirror vitre
🚪 porte door menuisier
🚰 robinet tap plombier plumber eau water
🚿 douche shower
🛁 baignoire bath
🚽 toilette wc vidange vidangeur toilet fosse
🧯 extincteur
💡 ampoule bulb electricien electrician
🔌 prise plug electricite
🔋 batterie battery
⚡ electricite lightning generateur groupe electrogene
🌡️ thermometre climatisation clim
❄️ froid cold frigo congelateur freezer climatiseur
🧊 glace ice frigo refrigerateur
🔥 feu fire soudeur welding soudure
🧹 balai broom menage cleaning menagere
🧽 eponge sponge nettoyage
🧼 savon soap lessive laundry blanchisserie
🧴 lotion produit
🪣 seau bucket peintre
🗑️ poubelle trash dechets
♻️ recyclage recycling
🛋️ canape sofa decorateur decoration decor
🛏️ lit bed
🪑 chaise chair
🖼️ cadre picture
🪴 plante plant
🧺 panier basket vannier linge
👔 chemise shirt pressing repassage
🚧 travaux road voirie
🕳️ trou puits fosse puisatier
🪵 bois log buche`],
    transport: ['🚚', `🚗 voiture car chauffeur driver
🚕 taxi
🚙 suv 4x4
🚐 minibus
🚌 bus
🚚 camion truck livraison delivery livreur
🚛 poids lourd semi convoyeur
🏍️ moto motorbike mototaxi
🛵 scooter
🚲 velo bike
🛺 tricycle tuk-tuk
🚜 tracteur tractor engin engins
⛽ carburant fuel station
🛞 roue pneu wheel tire vulcanisateur
🚂 train
✈️ avion plane
🚢 bateau ship
⛵ voilier boat
🛶 pirogue canoe
📦 colis parcel coursier courier
📮 poste mail
🧳 valise luggage demenageur mover demenagement
🗺️ carte map guide
🧭 boussole compass`],
    health: ['🩺', `⚕️ medical sante health
💉 injection seringue syringe vaccin
💊 medicament pill pharmacie pharmacy pharmacien
🩺 stethoscope medecin
🩹 pansement bandage soin
🦷 dent tooth dentiste dentist
👓 lunettes glasses opticien
🧬 adn dna laboratoire lab
🔬 microscope
🧠 cerveau brain psychologue
🫀 coeur heart cardio
🦴 os bone kine osteopathe
🚑 ambulance
🏥 hopital hospital clinique
🤰 enceinte maternite sage-femme midwife
👶 bebe baby babysitter baby-sitter nourrice
🧒 enfant child
👵 senior aide ainee elderly
🦽 fauteuil roulant wheelchair
🌿 plante medicinale herbes herbaliste tradipraticien`],
    beauty: ['💇', `💇 coiffure hair salon coiffeur coiffeuse
💇‍♀️ coiffeuse hairdresser femme
💇‍♂️ coiffeur hairdresser homme
💈 barbier barber
💅 ongles nails manucure prothesiste
💄 rouge levres makeup maquilleur maquilleuse
💋 beaute beauty
🧖‍♀️ spa esthetique estheticienne
💆 massage masseur masseuse
💆‍♂️ massage homme
🪮 peigne comb tresse tresseuse
🪒 rasoir razor
👗 robe dress couture mode stylisme
👘 tenue pagne
👠 chaussure shoe
👞 chaussure cordonnier cordonnerie
👜 sac bag maroquinier leather cuir
💍 bague ring bijoutier jewellery bijou
💎 diamant gem
👑 couronne crown
🕶️ lunettes soleil sunglasses garde du corps bodyguard
👒 chapeau hat
🧢 casquette cap
🧣 echarpe scarf
🧤 gants gloves
👕 tshirt vetement clothes
👖 pantalon jeans`],
    food: ['🍲', `🍲 plat dish cuisine cook cuisinier
🍳 oeuf egg friture cuisinier
🍔 burger fastfood fast-food
🍟 frites fries
🍕 pizza
🌭 hot-dog
🥪 sandwich
🌮 tacos
🍗 poulet chicken grillade braise
🍖 viande meat boucher butcher
🥩 steak
🐟 poisson fish poissonnier
🦐 crevette shrimp
🥖 pain bread boulanger baker baguette
🥐 croissant viennoiserie
🎂 gateau cake patissier pastry
🧁 cupcake
🍩 beignet donut
🍪 biscuit cookie
🍦 glace ice cream glacier
🍫 chocolat
🍽️ couvert dining traiteur caterer repas
🥘 mijote stew
🍛 riz curry rice
🍜 nouilles noodles soupe soup
🥗 salade salad
🍎 pomme apple fruit
🍌 banane banana
🍍 ananas pineapple
🥭 mangue mango
🍉 pasteque watermelon
🍅 tomate tomato
🥕 carotte carrot legume vegetable
🌽 mais corn
🥜 arachide peanut
☕ cafe coffee
🍵 the tea
🥤 boisson drink jus juice
🍺 biere beer bar
🍷 vin wine
🍾 champagne fete
🥛 lait milk
🧂 sel salt
🍴 fourchette fork restaurant
🔪 couteau knife boucher chef`],
    nature: ['🌳', `🌳 arbre tree jardinier gardener jardin
🌲 sapin pine foret forest
🌴 palmier palm
🌱 pousse sprout tondeur lawn pelouse
🌿 herbe herb defricheur defrichage
🌾 ble wheat champ field agriculteur
🌻 tournesol
🌹 rose fleur flower fleuriste florist
💐 bouquet
🍃 feuille leaf
🐄 vache cow elevage cattle eleveur
🐐 chevre goat
🐑 mouton sheep
🐖 porc pig
🐓 poule volaille poultry aviculteur
🐝 abeille bee miel honey apiculteur
🐕 chien dog veterinaire pet
🐈 chat cat
🐎 cheval horse
🦜 oiseau bird
🐠 aquarium poisson pisciculteur
💧 eau water goutte
🌊 vague wave
🏞️ paysage nature landscape
🏔️ montagne mountain
☀️ soleil sun solaire panneau solar
🌧️ pluie rain
🌍 monde africa afrique world`],
    art: ['🎭', `🎭 theatre masque culture comedien actor
🎨 palette peinture paint artiste
🖌️ pinceau brush peintre
🖍️ crayon
🎵 musique music note musicien
🎶 musique chanson
🎤 micro microphone chanteur chanteuse singer
🎧 casque headphones dj
🎹 piano clavier keyboard
🎸 guitare guitar guitariste
🥁 tambour drum batteur
🎷 saxophone
🎺 trompette trumpet
🎻 violon violin
🪘 tam-tam djembe percussion
🎬 cinema film clap realisateur
🎥 camera video videaste cameraman
📷 photo appareil photographe photographer
📸 photographie
📹 camescope
📺 television tele ecran screen
📻 radio
🎙️ studio podcast
💃 danse dance danseuse
🕺 danseur
🎪 cirque circus
🎉 fete party animation animateur
🎈 ballon balloon
🎁 cadeau gift
🪩 disco
🏺 poterie pottery potier vase
🗿 statue sculpteur sculptor
📚 livres books ecrivain writer librairie
📖 livre book
✍️ ecriture writing
🖋️ stylo pen plume
📝 note redaction
📰 journal newspaper presse press journaliste
🧩 puzzle jeu game
🎲 de dice
🎮 jeu video game
♟️ echecs chess`],
    sport: ['⚽', `⚽ football foot soccer
🏀 basket basketball
🏐 volley
🎾 tennis
🏉 rugby
🏓 ping-pong
🥊 boxe boxing
🥋 judo karate arts martiaux martial
🏋️ musculation fitness gym coach
🏃 course running
🚴 cyclisme cycling
🏊 natation swimming
🧘 yoga meditation
🤸 gymnastique
🏆 trophee trophy
🥇 medaille medal
🎯 cible target
⛳ golf`],
    tech: ['💻', `💻 ordinateur computer pc informatique
🖥️ bureau desktop
⌨️ clavier
🖱️ souris mouse
📱 telephone phone smartphone
📞 appel call
☎️ telephone fixe
📡 antenne antenna parabole satellite
🛜 wifi reseau network
🖨️ imprimante printer
💾 disquette sauvegarde
🎛️ regie sound
🤖 robot
🛰️ satellite
🔭 telescope
🔐 securite security
🛡️ bouclier shield agent securite security guard
🚨 alarme alarm sirene
🔎 loupe search enquete
📌 epingle pin
🏷️ etiquette label
🛒 panier courses shopping commerce
🏪 boutique shop magasin
🏛️ administration government
🕌 mosquee mosque
⛪ eglise church
🛕 temple
🎓 diplome graduate ecole school formation
🏫 ecole
🎒 cartable school bag`],
    symbols: ['⭐', `⭐ etoile star
🌟 etoile brillante
✨ brillant sparkle
❤️ coeur heart
💪 muscle force strong
🤝 poignee de main handshake accord
👍 pouce thumbs
🙏 priere pray
👏 bravo
✅ ok check
🔔 cloche bell
🏅 medaille
📍 lieu place location
🌐 web globe internet
♿ accessibilite
⚠️ attention
🆘 sos urgence
💯 cent`]
  };
  const norm = s => String(s).toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
  const GROUPS = Object.keys(D).map(id => ({ id, icon: D[id][0], items: D[id][1].split('\n').map(l => { const i = l.indexOf(' '); return { e: l.slice(0, i), k: norm(l.slice(i + 1)) }; }) }));
  const ALL = []; const seen = new Set();
  GROUPS.forEach(g => g.items.forEach(it => { if (!seen.has(it.e)) { seen.add(it.e); ALL.push(it); } }));

  function suggest(text) {
    const words = norm(text).split(/[^a-z0-9\-]+/).filter(w => w.length > 2);
    if (!words.length) return [];
    return ALL.map(it => { let sc = 0; words.forEach(w => { if (it.k.split(' ').some(k => k === w)) sc += 3; else if (it.k.includes(w)) sc += 1; }); return { it, sc }; })
      .filter(x => x.sc > 0).sort((a, b) => b.sc - a.sc).slice(0, 14).map(x => x.it.e);
  }

  function mount(root) {
    if (root.dataset.ready) return; root.dataset.ready = '1';
    const input = root.querySelector('input[type=hidden]'), prev = root.querySelector('[data-ep-prev]'), search = root.querySelector('[data-ep-search]');
    const tabs = root.querySelector('[data-ep-tabs]'), grid = root.querySelector('[data-ep-grid]'), sug = root.querySelector('[data-ep-sug]'), clear = root.querySelector('[data-ep-clear]');
    const labels = JSON.parse(root.dataset.groups || '{}'); let built = false, cur = GROUPS[0].id;
    const pick = e => { input.value = e; prev.textContent = e || root.dataset.empty || '🛠️'; root.querySelector('details').open = false; input.dispatchEvent(new Event('change', { bubbles: true })); };
    const btn = e => { const b = document.createElement('button'); b.type = 'button'; b.textContent = e; b.setAttribute('aria-label', e); b.addEventListener('click', () => pick(e)); return b; };
    const draw = () => {
      grid.textContent = ''; const q = norm(search.value.trim());
      const list = q ? ALL.filter(it => q.split(/\s+/).every(w => it.k.includes(w))) : (GROUPS.find(g => g.id === cur) || GROUPS[0]).items;
      list.forEach(it => grid.append(btn(it.e)));
      if (!list.length) { const p = document.createElement('p'); p.className = 'muted small'; p.textContent = root.dataset.none || ''; grid.append(p); }
      tabs.hidden = !!q;
    };
    const build = () => {
      if (built) return; built = true;
      GROUPS.forEach(g => { const b = document.createElement('button'); b.type = 'button'; b.className = 'ep-tab'; b.textContent = g.icon; b.title = labels[g.id] || g.id; b.setAttribute('aria-label', labels[g.id] || g.id);
        b.addEventListener('click', () => { cur = g.id; tabs.querySelectorAll('.ep-tab').forEach(x => x.classList.toggle('on', x === b)); search.value = ''; draw(); }); if (g.id === cur) b.classList.add('on'); tabs.append(b); });
      search.addEventListener('input', draw); draw();
    };
    const refreshSug = () => {
      const src = root.dataset.suggest ? document.querySelector(root.dataset.suggest) : null; sug.textContent = '';
      const list = src ? suggest(src.value) : []; sug.hidden = !list.length; list.forEach(e => sug.append(btn(e)));
      const st = root.querySelector('[data-ep-sugt]'); if (st) st.hidden = !list.length;
      if (list.length && !input.value && src && src.value.trim().length > 3) { /* simple suggestion, jamais imposée */ }
    };
    root.querySelector('details').addEventListener('toggle', e => { if (e.target.open) { build(); refreshSug(); } });
    const src = root.dataset.suggest ? document.querySelector(root.dataset.suggest) : null;
    if (src) src.addEventListener('input', () => { if (root.querySelector('details').open) refreshSug(); });
    if (clear) clear.addEventListener('click', () => pick(''));
  }
  const init = () => document.querySelectorAll('[data-emoji-picker]').forEach(mount);
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
  window.EKEmoji = { mount, suggest };
})();
