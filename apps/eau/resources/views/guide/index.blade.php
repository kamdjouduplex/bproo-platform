@extends(auth()->check() ? 'layouts.app' : 'layouts.public')

@section('title', 'Guide')

@section('content')
<article class="guide">
    <div class="page-head">
        <div>
            <h1>Guide d'utilisation</h1>
            <p class="lede">Les scénarios du quotidien : préparer l'unité, produire, vendre, encaisser, corriger une erreur et lire les chiffres.</p>
        </div>
        <button class="secondary no-print" type="button" onclick="window.print()">Imprimer</button>
    </div>

    <nav class="guide-toc" aria-label="Sommaire">
        <a href="#roles">Rôles</a>
        <a href="#demarrage">Mise en service</a>
        <a href="#referentiels">Référentiels</a>
        <a href="#produits">Produits</a>
        <a href="#stock">Stock</a>
        <a href="#production">Production</a>
        <a href="#ventes">Ventes</a>
        <a href="#paiements">Paiements</a>
        <a href="#clients">Clients</a>
        <a href="#depenses">Dépenses</a>
        <a href="#tableau">Tableau de bord</a>
        <a href="#rapports">Rapports</a>
        <a href="#comptes">Comptes</a>
        <a href="#limites">Ce qui est refusé</a>
        <a href="#sauvegarde">Sauvegarde</a>
    </nav>

    <section id="roles">
        <h2>Qui fait quoi</h2>
        <p>Le menu n'affiche que les écrans du rôle connecté. Un écran masqué reste interdit même si l'adresse est connue.</p>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Rôle</th><th>Peut</th></tr></thead>
                <tbody>
                    <tr>
                        <td>Administrateur</td>
                        <td>Tout : produits, stock, production, ventes, clients, paiements, dépenses, rapports, référentiels, paramètres et utilisateurs.</td>
                    </tr>
                    <tr>
                        <td>Opérateur de vente</td>
                        <td>Ventes, clients, paiements, consultation des produits et du stock, rapports de ventes et de stock.</td>
                    </tr>
                    <tr>
                        <td>Opérateur de production</td>
                        <td>Production, consultation des produits et du stock, rapports de production et de stock.</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <p>Le guide reste visible pour les trois rôles, et aussi avant la connexion.</p>
    </section>

    <section id="demarrage">
        <h2>Scénario — Mettre l'unité en service</h2>
        <ol>
            <li>Ouvrez l'application et connectez-vous avec le compte remis par l'administrateur.</li>
            <li>Cochez <strong>Rester connecté</strong> seulement sur un poste qui vous est réservé.</li>
            <li>Si un bandeau signale le mot de passe d'origine, changez-le dans <strong>Paramètres</strong>, puis <strong>Utilisateurs</strong>.</li>
            <li>Dans <strong>Paramètres</strong>, indiquez le nom de l'unité, le téléphone, l'adresse, la devise, le nombre de décimales, le fuseau horaire et le texte du pied de reçu. Aucune taxe n'est calculée.</li>
            <li>Préparez les listes dans <strong>Référentiels</strong>, puis les produits, puis le stock déjà présent, avant la première vente.</li>
        </ol>
    </section>

    <section id="referentiels">
        <h2>Scénario — Préparer les listes</h2>
        <p>Réservé à l'administrateur. Les valeurs se créent une fois, puis se choisissent dans les fiches. On ne les retape pas à chaque vente.</p>
        <ul>
            <li><strong>Formats d'emballage</strong> : sachet, bouteille, bidon, ou le nom que vous utilisez.</li>
            <li><strong>Unités de stock</strong> : l'unité comptée en production et en stock, par exemple « sachet ».</li>
            <li><strong>Conditionnements de vente</strong> : pack, sac, caisse. Le facteur est le nombre d'unités de stock contenues. Un pack de 20 a le facteur 20.</li>
            <li><strong>Catégories de clients</strong> : particulier, grossiste, revendeur, ou une autre catégorie.</li>
            <li><strong>Modes de paiement</strong> : espèces, virement, mobile money. Le code technique ne change plus après la création. Le libellé, lui, se modifie.</li>
            <li><strong>Catégories de dépenses</strong> : électricité, emballages, carburant, salaires, et les autres charges.</li>
        </ul>
        <p>Pour ajouter une ligne, saisissez le nom puis <strong>Ajouter</strong>. Pour la modifier, changez le nom ou décochez <strong>Actif</strong>, puis <strong>Enregistrer</strong>.</p>
        <p>Une valeur déjà utilisée par un produit, un client, une vente ou une dépense ne se supprime pas. Décochez <strong>Actif</strong> : elle disparaît des nouvelles saisies et reste sur l'historique. La renommer met à jour les fiches. Les ventes déjà imprimées gardent le nom et le facteur qu'elles avaient au moment de la vente.</p>
    </section>

    <section id="produits">
        <h2>Scénario — Créer un produit</h2>
        <p>Réservé à l'administrateur. Menu <strong>Produits et stock</strong>, bouton <strong>Nouveau produit</strong>.</p>
        <ol>
            <li>Donnez le nom et un code SKU unique.</li>
            <li>Choisissez le format et l'unité de stock dans les listes. Le volume, par exemple 50 cl ou 1,5 L, se saisit sur le produit.</li>
            <li>Indiquez le prix de vente de l'unité de stock. Le coût de production est facultatif : il sert seulement à estimer une marge plus tard.</li>
            <li>Indiquez le seuil d'alerte. Le produit passe en alerte quand le stock est inférieur ou égal à ce seuil.</li>
            <li>Cochez les conditionnements de vente qui concernent ce produit, par exemple le pack. Le facteur affiché vient des Référentiels. Laissez le prix vide pour qu'il soit calculé (prix de l'unité × facteur), ou saisissez un prix de pack différent.</li>
            <li>Laissez le produit actif, puis enregistrez.</li>
        </ol>
        <p>Le stock de départ peut être saisi sur cette même fiche, une seule fois. Après cela, le stock ne se corrige plus à la main dans la fiche : il suit la production, les ventes et les ajustements.</p>
        <h3>Lire la fiche et retrouver un produit</h3>
        <p>La liste se filtre par nom, SKU, format ou volume, et par les produits en alerte. Elle indique la valeur du stock au prix de vente. Ouvrez <strong>Fiche</strong> pour voir les conditionnements, les derniers mouvements et, pour la vente, les dernières ventes de ce produit. Le bouton <strong>Vendre</strong> ouvre une vente déjà placée sur ce produit.</p>
        <h3>Changer un prix ou désactiver un produit</h3>
        <p>Ouvrez <strong>Modifier</strong> sur la ligne du produit. Un produit inactif ne peut plus être produit ni vendu. Ses ventes passées restent visibles. Pour revoir aussi les produits inactifs, utilisez le lien en haut de la liste. La marge par unité n'apparaît que si un coût de production est renseigné.</p>
    </section>

    <section id="stock">
        <h2>Scénario — Entrer le stock déjà en rayon</h2>
        <p>Réservé à l'administrateur. <strong>Produits et stock</strong>, onglet <strong>Stock initial</strong>.</p>
        <ol>
            <li>Choisissez le produit.</li>
            <li>Saisissez la quantité réellement présente, en unité de stock. Les quantités sont des nombres entiers.</li>
            <li>Indiquez la date et un motif, par exemple « inventaire d'ouverture ».</li>
            <li>Enregistrez. Le stock augmente de cette quantité, une seule fois pour ce produit.</li>
        </ol>
        <p>Un second stock initial sur le même produit est refusé. La correction suivante est un ajustement.</p>
        <h3>Scénario — Casse, perte, péremption ou écart d'inventaire</h3>
        <p>Onglet <strong>Ajustement</strong>.</p>
        <ul>
            <li><strong>Sortie</strong> retire du stock : casse, perte, produit périmé.</li>
            <li><strong>Entrée</strong> ajoute du stock : l'inventaire physique a trouvé plus que le logiciel.</li>
        </ul>
        <p>Le motif est obligatoire. Une sortie qui descendrait le stock sous zéro est refusée. L'historique des mouvements, onglet <strong>Mouvements</strong>, montre la date, le produit, le type, la quantité, le stock après l'opération, le motif et l'auteur. Rien ne modifie le stock sans laisser cette trace.</p>
        <h3>Alerte de stock bas</h3>
        <p>Un produit actif dont le stock est au seuil ou en dessous apparaît en orange dans la liste, sur le tableau de bord, et comme pastille sur le menu <strong>Produits et stock</strong>.</p>
    </section>

    <section id="production">
        <h2>Scénario — Enregistrer la production du jour</h2>
        <p>Administrateur ou opérateur de production. Menu <strong>Production</strong>, <strong>Nouvelle production</strong>.</p>
        <ol>
            <li>Choisissez la date et un produit actif.</li>
            <li>Saisissez la quantité brute produite, puis la quantité rejetée, perdue ou abîmée. Le rejeté ne peut pas dépasser le brut.</li>
            <li>La quantité qui entre en stock est le net : brut moins rejeté. Exemple : 10 produits et 2 rejetés ajoutent 8 au stock.</li>
            <li>Le coût des intrants est facultatif. Il reste une note de production. S'il s'agit d'une facture payée, enregistrez-la aussi dans <strong>Dépenses</strong>.</li>
            <li>Ajoutez une note si besoin, puis enregistrez.</li>
        </ol>
        <p>La fiche affiche la référence, du type PROD-date-numéro, le brut, le rejeté et le net. Envoyer deux fois le même formulaire ne crée pas un second mouvement de stock.</p>
        <h3>Scénario — Annuler une production</h3>
        <p>Réservé à l'administrateur, depuis la fiche de la production. Indiquez le motif. Le net est retiré du stock, si le stock restant le permet. La fiche n'est pas effacée : elle passe au statut annulée, avec le motif. Une production déjà annulée ne peut pas l'être une seconde fois.</p>
    </section>

    <section id="ventes">
        <h2>Scénario — Vendre au comptant</h2>
        <p>Administrateur ou opérateur de vente. Menu <strong>Ventes</strong>, <strong>Nouvelle vente</strong>.</p>
        <ol>
            <li>Vérifiez la date et l'heure.</li>
            <li>Choisissez <strong>Passant — vente au comptant (sans fiche client)</strong> pour vendre à une personne de passage. Aucune fiche nominative n'est nécessaire.</li>
            <li>Choisissez le produit, le conditionnement et la quantité. Le prix proposé est celui du produit. Vous pouvez le modifier pour cette vente. Sous la ligne, le formulaire indique combien d'unités de stock sortent et combien il en resterait.</li>
            <li>Ajoutez une autre ligne si la vente contient plusieurs produits. Deux lignes du même produit partagent le même stock : le formulaire refuse l'enregistrement si le total dépasse le disponible.</li>
            <li>Le total se calcule seul. Pour un passant, le montant encaissé est verrouillé sur le total. Pour un client nommé, le bouton <strong>Encaisser la totalité</strong> remplit ce montant, ou vous saisissez un acompte.</li>
            <li>Choisissez le mode de paiement et, si besoin, la référence du mobile money ou du bordereau.</li>
            <li>Enregistrez. Le stock baisse tout de suite.</li>
        </ol>
        <p>La vente reçoit un numéro VTE-date-numéro. Ouvrez-la puis <strong>Imprimer le reçu</strong>. Le reçu reprend les produits, les quantités, le total et l'encaissement.</p>
        <h3>Scénario — Vendre un pack, un sac ou une caisse</h3>
        <p>Sur la ligne de vente, choisissez le conditionnement, pas l'unité de base. Vendre 1 pack dont le facteur est 20 retire 20 unités du stock. La colonne « stock sorti » de la fiche de vente montre cette quantité.</p>
        <h3>Scénario — Vendre à crédit</h3>
        <p>Choisissez un client nommé, pas le client comptant. Saisissez le montant encaissé maintenant : tout, une partie, ou zéro. Le reste devient une créance. Le statut est <strong>Payée</strong>, <strong>Partielle</strong> ou <strong>À crédit</strong>.</p>
        <p>Une vente à un passant ne peut pas rester à crédit. Choisissez un client nommé pour enregistrer un paiement partiel ou différé.</p>
        <h3>Scénario — Le stock ne suffit pas</h3>
        <p>La vente est refusée et le stock ne change pas. Produisez, ajustez le stock, ou baissez la quantité. Vendre en dessous de zéro n'est pas permis.</p>
        <h3>Scénario — Accorder une remise</h3>
        <p>Le champ remise apparaît pour l'administrateur, et pour l'opérateur de vente seulement si <strong>Paramètres</strong> l'y autorise. La remise ne peut pas dépasser le sous-total. Sans cette autorisation, une remise supérieure à zéro est refusée et aucune vente n'est créée.</p>
        <h3>Scénario — Retrouver une vente</h3>
        <p>La liste se filtre par dates, numéro, client, produit, document (confirmée ou annulée) et statut de paiement. Les cartes au-dessus totalisent seulement les ventes confirmées de la sélection : chiffre, encaissé et reste à encaisser. Les ventes annulées restent dans la liste, sans entrer dans ces totaux.</p>
        <h3>Scénario — Annuler une vente</h3>
        <p>Ouvrez la vente, indiquez le motif, puis <strong>Annuler la vente</strong>. Le stock des lignes est rétabli et les encaissements liés sont annulés. La vente et son numéro restent visibles, avec le motif. On ne l'efface pas, et on ne l'annule pas deux fois.</p>
    </section>

    <section id="paiements">
        <h2>Scénario — Encaisser un solde plus tard</h2>
        <p>Administrateur ou opérateur de vente. Depuis la vente encore due, bouton <strong>Encaisser le solde</strong>, ou menu <strong>Paiements</strong>, <strong>Nouveau paiement</strong>.</p>
        <ol>
            <li>Choisissez le client.</li>
            <li>Pour viser une vente précise, choisissez-la. Le montant ne peut pas dépasser le reste de cette vente.</li>
            <li>Sans vente précise, le montant est réparti sur les ventes les plus anciennes encore ouvertes, puis sur le solde d'ouverture s'il en reste.</li>
            <li>Choisissez le mode, la date, et la référence si vous en avez une.</li>
            <li>Enregistrez. Le paiement a son propre numéro. Il n'est pas confondu avec la vente.</li>
        </ol>
        <p>Un paiement ne peut pas dépasser ce que le client doit encore. L'application ne crée pas d'avoir. Le client comptant n'a pas de compte : son encaissement se fait au moment de la vente.</p>
        <p>Envoyer deux fois le même formulaire ne crée pas un second encaissement.</p>
    </section>

    <section id="clients">
        <h2>Scénario — Ouvrir un compte client</h2>
        <p>Administrateur ou opérateur de vente. Menu <strong>Clients</strong>, <strong>Nouveau client</strong>.</p>
        <ol>
            <li>Saisissez le nom ou la raison sociale, le téléphone et l'adresse si vous les avez.</li>
            <li>Choisissez la catégorie dans la liste des Référentiels.</li>
            <li>Si le client devait déjà de l'argent avant l'utilisation du logiciel, saisissez ce solde d'ouverture et sa date. Il ne peut pas être négatif.</li>
            <li>Enregistrez.</li>
        </ol>
        <p>La fiche montre le solde dû, les ventes, les paiements et le relevé : solde d'ouverture, ventes, paiements, ajustements, solde de clôture. Le solde de clôture est le solde du compte.</p>
        <h3>Scénario — Corriger un solde</h3>
        <p>Tant qu'aucune vente, aucun paiement et aucun ajustement n'existe, le solde d'ouverture se modifie sur la fiche. Ensuite, il est figé. Utilisez <strong>Ajustement</strong> sur la fiche, avec un montant et un motif. Un ajustement qui rendrait le solde négatif est refusé.</p>
        <p>Le client comptant reste actif. On ne lui met pas de solde.</p>
    </section>

    <section id="depenses">
        <h2>Scénario — Noter une charge</h2>
        <p>Réservé à l'administrateur. Menu <strong>Dépenses</strong>, <strong>Nouvelle dépense</strong>.</p>
        <ol>
            <li>Choisissez la date et la catégorie. Les catégories se gèrent dans <strong>Référentiels</strong>.</li>
            <li>Décrivez la charge et saisissez le montant.</li>
            <li>Indiquez le mode de paiement, le bénéficiaire et une référence de facture si vous les avez. Il n'y a pas de pièce jointe : la référence sert à retrouver le papier.</li>
            <li>Cochez <strong>Déjà payée</strong> si l'argent est sorti. Décochez-la si la charge est seulement constatée.</li>
        </ol>
        <p>La liste se filtre par dates et par catégorie. Les rapports distinguent les dépenses enregistrées et celles déjà payées.</p>
        <h3>Scénario — Annuler une dépense</h3>
        <p>Depuis la liste, annulez-la avec un motif. Elle reste visible, au statut annulée. Elle ne compte plus dans les totaux des dépenses confirmées.</p>
    </section>

    <section id="tableau">
        <h2>Scénario — Lire la journée, la semaine ou le mois</h2>
        <p>Le <strong>Tableau de bord</strong> s'ouvre à la connexion. Choisissez Jour, Semaine ou Mois, une date, puis <strong>Afficher</strong>. <strong>Précédent</strong> et <strong>Suivant</strong> décalent la période. La semaine commence le lundi.</p>
        <p>Selon le rôle, les cartes montrent la production nette, le brut, le rejeté, le chiffre d'affaires, les unités vendues, les encaissements, les créances et les dépenses du jour ou de la période.</p>
        <p>Le chiffre d'affaires est le total des ventes confirmées. Les encaissements sont l'argent reçu. Ce ne sont pas les mêmes montants : une vente à crédit augmente le chiffre d'affaires sans augmenter la caisse. Les créances et le stock affichés sont la situation actuelle, pas seulement celle de la date choisie.</p>
        <p>Le graphique compare le chiffre d'affaires et les encaissements. La liste du bas rappelle le stock et les alertes.</p>
    </section>

    <section id="rapports">
        <h2>Scénario — Sortir un rapport</h2>
        <p>Menu <strong>Rapports</strong>. Choisissez l'onglet autorisé pour votre rôle, les dates, puis <strong>Filtrer</strong>.</p>
        <ul>
            <li><strong>Ventes</strong> : total, nombre, répartition par statut de paiement, par produit et par client.</li>
            <li><strong>Production</strong> : brut, rejeté et net, par période et par produit.</li>
            <li><strong>Stock</strong> : stock actuel, alertes, ajustements et mouvements de la période.</li>
            <li><strong>Synthèse</strong>, administrateur seulement : ventes, encaissements, créances, dépenses enregistrées, dépenses payées, et marge brute estimée.</li>
        </ul>
        <p>La marge brute estimée apparaît seulement si chaque ligne vendue a un coût de production. C'est le chiffre d'affaires diminué du coût des unités sorties. Ce n'est pas un bénéfice net, et ce n'est pas la trésorerie.</p>
        <p><strong>Exporter CSV</strong> télécharge le rapport filtré. Le fichier s'ouvre dans un tableur. Le séparateur est le point-virgule.</p>
    </section>

    <section id="comptes">
        <h2>Scénario — Ajouter une personne ou changer un mot de passe</h2>
        <p>Réservé à l'administrateur. <strong>Paramètres</strong>, puis <strong>Utilisateurs</strong>.</p>
        <ol>
            <li>Créez la personne avec son nom, son e-mail, un mot de passe et son rôle.</li>
            <li>Pour changer un mot de passe, ouvrez <strong>Modifier</strong> et saisissez le nouveau mot de passe deux fois. Laissez ces champs vides pour garder l'ancien.</li>
            <li>Décochez <strong>Actif</strong> pour fermer un accès sans effacer l'historique.</li>
        </ol>
        <p>Vous ne pouvez pas désactiver votre propre compte. Il doit toujours rester au moins un administrateur actif.</p>
    </section>

    <section id="limites">
        <h2>Ce que l'application refuse</h2>
        <ul>
            <li>Produire ou vendre un produit inactif.</li>
            <li>Rejeter plus que la quantité produite.</li>
            <li>Vendre plus que le stock disponible.</li>
            <li>Laisser un reste à payer au client comptant.</li>
            <li>Encaisser plus que le dû, ou encaisser une vente annulée.</li>
            <li>Créer un avoir client, ou un solde d'ouverture négatif.</li>
            <li>Changer le facteur d'un conditionnement déjà vendu sur les ventes passées.</li>
            <li>Supprimer une vente, une production, un paiement ou une dépense confirmés. On les annule, avec un motif, et la ligne reste.</li>
            <li>Ajuster le stock sans motif, ou faire passer le stock sous zéro.</li>
            <li>Saisir deux fois la même opération en renvoyant le formulaire : la seconde tentative est ignorée.</li>
            <li>Ouvrir un menu qui n'est pas celui de votre rôle.</li>
        </ul>
        <p>Un message rouge explique le refus. Corrigez la saisie et recommencez. Les messages verts confirment que l'opération est enregistrée.</p>
    </section>

    <section id="sauvegarde">
        <h2>Scénario — Conserver une copie des données</h2>
        <p>Sur le poste où l'application est installée, la personne qui l'administre lance la commande <strong>php artisan eau:backup</strong> depuis le dossier de l'application. La copie est déposée dans le dossier des sauvegardes. Pour la remettre en place, on arrête l'application et on remplace le fichier de base par cette copie. Le détail est dans le guide d'installation remis avec l'application.</p>
    </section>
</article>
@endsection
