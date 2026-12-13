<?php

/**
 * @file
 * Interface translations for the demo's own text (French, Portuguese, Arabic),
 * for strings in code (locale) and in the list pages' configuration (config overrides).
 * Written by Claude for the demo; to be reviewed by the Commission's translators.
 *
 * Run: vendor/bin/drush php:script ../tools/drupal/translate_ui.php
 */

$T = [

  'Search' => ['fr' => 'Recherche', 'pt-pt' => 'Pesquisa', 'ar' => 'بحث'],
  'Search the documents' => ['fr' => 'Rechercher dans les documents', 'pt-pt' => 'Pesquisar nos documentos', 'ar' => 'البحث في الوثائق'],
  'For example: torture, fair trial, Kenya' => ['fr' => 'Par exemple : torture, procès équitable, Kenya', 'pt-pt' => 'Por exemplo: tortura, julgamento justo, Quénia', 'ar' => 'مثال: التعذيب، المحاكمة العادلة، كينيا'],
  'Search is not configured on this copy of the site.' => ['fr' => "La recherche n'est pas configurée sur cette copie du site.", 'pt-pt' => 'A pesquisa não está configurada nesta cópia do site.', 'ar' => 'البحث غير مهيأ في هذه النسخة من الموقع.'],
  'Search is not available right now. Please try again in a moment.' => ['fr' => "La recherche n'est pas disponible pour le moment. Réessayez dans un instant.", 'pt-pt' => 'A pesquisa não está disponível de momento. Tente novamente daqui a pouco.', 'ar' => 'البحث غير متاح حاليًا. يرجى المحاولة بعد قليل.'],
  'remove' => ['fr' => 'retirer', 'pt-pt' => 'remover', 'ar' => 'إزالة'],
  'Show all @n' => ['fr' => 'Tout afficher (@n)', 'pt-pt' => 'Mostrar todos (@n)', 'ar' => 'عرض الكل (@n)'],
  'Machine translation' => ['fr' => 'Traduction automatique', 'pt-pt' => 'Tradução automática', 'ar' => 'ترجمة آلية'],
  '@ms ms' => ['fr' => '@ms ms', 'pt-pt' => '@ms ms', 'ar' => '@ms مللي ثانية'],
  'Pages' => ['fr' => 'Pages', 'pt-pt' => 'Páginas', 'ar' => 'الصفحات'],
  'Previous' => ['fr' => 'Précédent', 'pt-pt' => 'Anterior', 'ar' => 'السابق'],
  'Next' => ['fr' => 'Suivant', 'pt-pt' => 'Seguinte', 'ar' => 'التالي'],
  'Page @p of @n' => ['fr' => 'Page @p sur @n', 'pt-pt' => 'Página @p de @n', 'ar' => 'الصفحة @p من @n'],
  'Filters' => ['fr' => 'Filtres', 'pt-pt' => 'Filtros', 'ar' => 'المرشحات'],
  'Nothing matches. Try fewer words or remove a filter.' => ['fr' => 'Aucun résultat. Essayez avec moins de mots ou retirez un filtre.', 'pt-pt' => 'Sem resultados. Tente menos palavras ou remova um filtro.', 'ar' => 'لا توجد نتائج. جرّب كلمات أقل أو أزل مرشحًا.'],
  "1 result\x03@count results" => ['fr' => "1 résultat\x03@count résultats", 'pt-pt' => "1 resultado\x03@count resultados"],

  'Analysis' => ['fr' => 'Analyse', 'pt-pt' => 'Análise', 'ar' => 'التحليل'],
  'Two charts drawn from the live content of this site. When a decision or a citation is added and published, both update by themselves.' => [
    'fr' => "Deux graphiques tirés du contenu du site. Quand une décision ou une citation est ajoutée et publiée, ils se mettent à jour d'eux-mêmes.",
    'pt-pt' => 'Dois gráficos construídos a partir do conteúdo do site. Quando uma decisão ou citação é acrescentada e publicada, ambos se atualizam sozinhos.',
    'ar' => 'رسمان بيانيان مأخوذان من محتوى الموقع مباشرة. عند إضافة قرار أو إحالة ونشرهما، يتحدث الرسمان تلقائيًا.'],
  'How the decisions cite each other' => ['fr' => 'Comment les décisions se citent entre elles', 'pt-pt' => 'Como as decisões se citam entre si', 'ar' => 'كيف تستشهد القرارات ببعضها'],
  '@in decisions in this sample and @out decisions they cite from outside it, linked by @e citations. Each circle sits at its year; the bigger the circle, the more often it is cited. Select a circle to draw its links and read the cited paragraphs.' => [
    'fr' => "@in décisions de l'échantillon et @out décisions hors échantillon qu'elles citent, reliées par @e citations. Chaque cercle est placé à son année ; plus il est grand, plus il est cité. Sélectionnez un cercle pour afficher ses liens et lire les paragraphes cités.",
    'pt-pt' => '@in decisões desta amostra e @out decisões de fora que elas citam, ligadas por @e citações. Cada círculo está no seu ano; quanto maior, mais vezes é citado. Selecione um círculo para ver as ligações e ler os parágrafos citados.',
    'ar' => '@in قرارًا في هذه العينة و@out قرارًا من خارجها تستشهد بها، تربطها @e إحالة. يقع كل دائرة في سنتها، وكلما كبرت الدائرة زاد الاستشهاد بها. اختر دائرة لعرض روابطها وقراءة الفقرات المستشهد بها.'],
  'In this sample' => ['fr' => "Dans l'échantillon", 'pt-pt' => 'Nesta amostra', 'ar' => 'ضمن العينة'],
  'Outside the sample' => ['fr' => "Hors de l'échantillon", 'pt-pt' => 'Fora da amostra', 'ar' => 'خارج العينة'],
  'Not in this sample' => ['fr' => "Hors de l'échantillon", 'pt-pt' => 'Fora desta amostra', 'ar' => 'ليس ضمن هذه العينة'],
  'Size: times cited' => ['fr' => 'Taille : nombre de citations', 'pt-pt' => 'Tamanho: vezes citado', 'ar' => 'الحجم: عدد مرات الاستشهاد'],
  'Show the figures as a table' => ['fr' => 'Afficher les chiffres sous forme de tableau', 'pt-pt' => 'Mostrar os números numa tabela', 'ar' => 'عرض الأرقام في جدول'],
  'Decision' => ['fr' => 'Décision', 'pt-pt' => 'Decisão', 'ar' => 'القرار'],
  'Cites' => ['fr' => 'Cite', 'pt-pt' => 'Cita', 'ar' => 'يستشهد بـ'],
  'Yes' => ['fr' => 'Oui', 'pt-pt' => 'Sim', 'ar' => 'نعم'],
  'No' => ['fr' => 'Non', 'pt-pt' => 'Não', 'ar' => 'لا'],
  'cited by' => ['fr' => 'cité par', 'pt-pt' => 'citado por', 'ar' => 'استُشهد به'],
  'cites' => ['fr' => 'cite', 'pt-pt' => 'cita', 'ar' => 'يستشهد بـ'],
  'Open the decision' => ['fr' => 'Ouvrir la décision', 'pt-pt' => 'Abrir a decisão', 'ar' => 'فتح القرار'],
  'This decision cites' => ['fr' => 'Cette décision cite', 'pt-pt' => 'Esta decisão cita', 'ar' => 'يستشهد هذا القرار بـ'],
  'paragraph' => ['fr' => 'paragraphe', 'pt-pt' => 'parágrafo', 'ar' => 'الفقرة'],
  'The cited paragraph is not identified.' => ['fr' => "Le paragraphe cité n'est pas identifié.", 'pt-pt' => 'O parágrafo citado não está identificado.', 'ar' => 'الفقرة المستشهد بها غير محددة.'],
  'Documents' => ['fr' => 'Documents', 'pt-pt' => 'Documentos', 'ar' => 'الوثائق'],
  'Select a circle to see its citations and read the cited paragraphs.' => ['fr' => 'Sélectionnez un cercle pour voir ses citations et lire les paragraphes cités.', 'pt-pt' => 'Selecione um círculo para ver as citações e ler os parágrafos citados.', 'ar' => 'اختر دائرة لعرض إحالاتها وقراءة الفقرات المستشهد بها.'],
  'Activity by year' => ['fr' => 'Activité par année', 'pt-pt' => 'Atividade por ano', 'ar' => 'النشاط حسب السنة'],
  'Documents published, decisions adopted and recommendations made each year in this sample. Each count has its own chart and its own scale, so the three can be compared by shape, not height. The full site would show every year since 1987.' => [
    'fr' => "Documents publiés, décisions adoptées et recommandations formulées chaque année dans l'échantillon. Chaque série a son propre graphique et sa propre échelle : comparez les formes, pas les hauteurs. Le site complet montrerait chaque année depuis 1987.",
    'pt-pt' => 'Documentos publicados, decisões adotadas e recomendações feitas em cada ano desta amostra. Cada contagem tem o seu gráfico e a sua escala: compare as formas, não as alturas. O site completo mostraria todos os anos desde 1987.',
    'ar' => 'الوثائق المنشورة والقرارات المعتمدة والتوصيات الصادرة كل سنة في هذه العينة. لكل عدد رسمه ومقياسه الخاص، فقارن الأشكال لا الارتفاعات. سيعرض الموقع الكامل كل سنة منذ 1987.'],
  "Demonstration. This is not an official page of the African Commission on Human and Peoples' Rights." => [
    'fr' => "Démonstration. Cette page n'est pas une page officielle de la Commission africaine des droits de l'homme et des peuples.",
    'pt-pt' => 'Demonstração. Esta não é uma página oficial da Comissão Africana dos Direitos Humanos e dos Povos.',
    'ar' => 'عرض تجريبي. هذه ليست صفحة رسمية للجنة الأفريقية لحقوق الإنسان والشعوب.'],
  'This text is not yet available in @page. It is shown in @shown.' => [
    'fr' => "Ce texte n'est pas encore disponible en @page. Il est affiché en @shown.",
    'pt-pt' => 'Este texto ainda não está disponível em @page. É apresentado em @shown.',
    'ar' => 'هذا النص غير متوفر بعد باللغة @page. يُعرض باللغة @shown.'],
  'Machine translation, not yet reviewed. The original is in @orig.' => [
    'fr' => "Traduction automatique, pas encore relue. L'original est en @orig.",
    'pt-pt' => 'Tradução automática, ainda não revista. O original está em @orig.',
    'ar' => 'ترجمة آلية لم تتم مراجعتها بعد. النص الأصلي باللغة @orig.'],
  'Communication @n' => ['fr' => 'Communication @n', 'pt-pt' => 'Comunicação @n', 'ar' => 'البلاغ @n'],
  'paragraph @p' => ['fr' => 'paragraphe @p', 'pt-pt' => 'parágrafo @p', 'ar' => 'الفقرة @p'],
  'paragraph @n' => ['fr' => 'paragraphe @n', 'pt-pt' => 'parágrafo @n', 'ar' => 'الفقرة @n'],
  '@ins, article @a' => ['fr' => '@ins, article @a', 'pt-pt' => '@ins, artigo @a', 'ar' => '@ins، المادة @a'],
  'a decision' => ['fr' => 'une décision', 'pt-pt' => 'uma decisão', 'ar' => 'قرار'],
  'not in this sample' => ['fr' => "hors de l'échantillon", 'pt-pt' => 'fora desta amostra', 'ar' => 'خارج هذه العينة'],
  'Date' => ['fr' => 'Date', 'pt-pt' => 'Data', 'ar' => 'التاريخ'],
  'Countries' => ['fr' => 'Pays', 'pt-pt' => 'Países', 'ar' => 'البلدان'],
  'Country' => ['fr' => 'Pays', 'pt-pt' => 'País', 'ar' => 'البلد'],
  'Session' => ['fr' => 'Session', 'pt-pt' => 'Sessão', 'ar' => 'الدورة'],
  'Themes' => ['fr' => 'Thèmes', 'pt-pt' => 'Temas', 'ar' => 'المواضيع'],
  'Theme' => ['fr' => 'Thème', 'pt-pt' => 'Tema', 'ar' => 'الموضوع'],
  'Type' => ['fr' => 'Type', 'pt-pt' => 'Tipo', 'ar' => 'النوع'],
  'Title' => ['fr' => 'Titre', 'pt-pt' => 'Título', 'ar' => 'العنوان'],
  'Title contains' => ['fr' => 'Titre contenant', 'pt-pt' => 'Título contém', 'ar' => 'العنوان يتضمن'],
  'Text contains' => ['fr' => 'Texte contenant', 'pt-pt' => 'Texto contém', 'ar' => 'النص يتضمن'],
  'Apply' => ['fr' => 'Appliquer', 'pt-pt' => 'Aplicar', 'ar' => 'تطبيق'],
  'Reset' => ['fr' => 'Réinitialiser', 'pt-pt' => 'Repor', 'ar' => 'إعادة تعيين'],
  'Nothing matches these filters.' => ['fr' => 'Aucun résultat pour ces filtres.', 'pt-pt' => 'Nenhum resultado para estes filtros.', 'ar' => 'لا توجد نتائج مطابقة لهذه المرشحات.'],
  'Page on achpr.au.int' => ['fr' => 'Page sur achpr.au.int', 'pt-pt' => 'Página em achpr.au.int', 'ar' => 'الصفحة على achpr.au.int'],
  'PDF' => ['fr' => 'PDF', 'pt-pt' => 'PDF', 'ar' => 'PDF'],
  'Contents' => ['fr' => 'Sommaire', 'pt-pt' => 'Índice', 'ar' => 'المحتويات'],
  'No readable text yet. Use the page on achpr.au.int.' => ['fr' => "Pas encore de texte lisible. Consultez la page sur achpr.au.int.", 'pt-pt' => 'Ainda sem texto legível. Consulte a página em achpr.au.int.', 'ar' => 'لا يوجد نص مقروء بعد. استخدم الصفحة على achpr.au.int.'],
  'Recommendations in this document' => ['fr' => 'Recommandations de ce document', 'pt-pt' => 'Recomendações deste documento', 'ar' => 'التوصيات الواردة في هذه الوثيقة'],
  'Addressed to' => ['fr' => 'Destinataires', 'pt-pt' => 'Destinatários', 'ar' => 'موجهة إلى'],
  'Decision on a communication' => ['fr' => 'Décision sur une communication', 'pt-pt' => 'Decisão sobre uma comunicação', 'ar' => 'قرار بشأن بلاغ'],
  'Communication' => ['fr' => 'Communication', 'pt-pt' => 'Comunicação', 'ar' => 'البلاغ'],
  'Respondent state' => ['fr' => 'État défendeur', 'pt-pt' => 'Estado demandado', 'ar' => 'الدولة المدعى عليها'],
  'Outcome' => ['fr' => 'Issue', 'pt-pt' => 'Resultado', 'ar' => 'النتيجة'],
  'Cited by' => ['fr' => 'Cité par', 'pt-pt' => 'Citado por', 'ar' => 'استشهدت به'],
  'Open the page' => ['fr' => 'Ouvrir la page', 'pt-pt' => 'Abrir a página', 'ar' => 'فتح الصفحة'],
  'Close' => ['fr' => 'Fermer', 'pt-pt' => 'Fechar', 'ar' => 'إغلاق'],
  'Loading…' => ['fr' => 'Chargement…', 'pt-pt' => 'A carregar…', 'ar' => 'جارٍ التحميل…'],
  'This paragraph could not be found.' => ['fr' => 'Ce paragraphe est introuvable.', 'pt-pt' => 'Não foi possível encontrar este parágrafo.', 'ar' => 'تعذر العثور على هذه الفقرة.'],
  'Library' => ['fr' => 'Bibliothèque', 'pt-pt' => 'Biblioteca', 'ar' => 'المكتبة'],
  'Decisions' => ['fr' => 'Décisions', 'pt-pt' => 'Decisões', 'ar' => 'القرارات'],
  'Decisions on communications' => ['fr' => 'Décisions sur les communications', 'pt-pt' => 'Decisões sobre comunicações', 'ar' => 'القرارات بشأن البلاغات'],
  'Recommendations' => ['fr' => 'Recommandations', 'pt-pt' => 'Recomendações', 'ar' => 'التوصيات'],
  'Recommendation' => ['fr' => 'Recommandation', 'pt-pt' => 'Recomendação', 'ar' => 'التوصية'],
  'Source' => ['fr' => 'Source', 'pt-pt' => 'Fonte', 'ar' => 'المصدر'],
  'Year' => ['fr' => 'Année', 'pt-pt' => 'Ano', 'ar' => 'السنة'],
  'News' => ['fr' => 'Actualités', 'pt-pt' => 'Notícias', 'ar' => 'الأخبار'],
  'Latest documents' => ['fr' => 'Derniers documents', 'pt-pt' => 'Documentos mais recentes', 'ar' => 'أحدث الوثائق'],
  "Documents of the African Commission on Human and Peoples' Rights" => ['fr' => "Documents de la Commission africaine des droits de l'homme et des peuples", 'pt-pt' => 'Documentos da Comissão Africana dos Direitos Humanos e dos Povos', 'ar' => 'وثائق اللجنة الأفريقية لحقوق الإنسان والشعوب'],
  'Resolutions, reports, communiqués, state reports and more.' => ['fr' => 'Résolutions, rapports, communiqués, rapports des États et plus encore.', 'pt-pt' => 'Resoluções, relatórios, comunicados, relatórios dos Estados e mais.', 'ar' => 'قرارات وتقارير وبلاغات صحفية وتقارير الدول وغيرها.'],
  'Decisions on communications, paragraph by paragraph, with what each one cites.' => ['fr' => 'Les décisions sur les communications, paragraphe par paragraphe, avec ce que chacune cite.', 'pt-pt' => 'Decisões sobre comunicações, parágrafo a parágrafo, com o que cada uma cita.', 'ar' => 'القرارات بشأن البلاغات، فقرة فقرة، مع ما يستشهد به كل منها.'],
  'What the Commission asked States and others to do.' => ['fr' => 'Ce que la Commission a demandé aux États et aux autres acteurs.', 'pt-pt' => 'O que a Comissão pediu aos Estados e a outros atores.', 'ar' => 'ما طلبته اللجنة من الدول والجهات الأخرى.'],
  'Press releases, communiqués and statements.' => ['fr' => 'Communiqués de presse, communiqués finaux et déclarations.', 'pt-pt' => 'Comunicados de imprensa, comunicados finais e declarações.', 'ar' => 'البيانات الصحفية والبلاغات والتصريحات.'],
  "This demonstration rebuilds a sample of the African Commission's documents in Drupal: about one hundred documents, fourteen decisions and the recommendations inside them, in English, French, Portuguese and Arabic." => [
    'fr' => "Cette démonstration reconstruit dans Drupal un échantillon des documents de la Commission africaine : une centaine de documents, quatorze décisions et les recommandations qu'ils contiennent, en anglais, français, portugais et arabe.",
    'pt-pt' => 'Esta demonstração reconstrói no Drupal uma amostra dos documentos da Comissão Africana: cerca de cem documentos, catorze decisões e as recomendações neles contidas, em inglês, francês, português e árabe.',
    'ar' => 'يعيد هذا العرض التجريبي بناء عينة من وثائق اللجنة الأفريقية في دروبال: نحو مئة وثيقة وأربعة عشر قرارًا والتوصيات الواردة فيها، بالإنجليزية والفرنسية والبرتغالية والعربية.'],
  'A sample of documents from the African Commission, in the languages available. Search with filters comes in a later step.' => [
    'fr' => "Un échantillon de documents de la Commission africaine, dans les langues disponibles. La recherche avec filtres viendra dans une étape suivante.",
    'pt-pt' => 'Uma amostra de documentos da Comissão Africana, nas línguas disponíveis. A pesquisa com filtros chega numa etapa seguinte.',
    'ar' => 'عينة من وثائق اللجنة الأفريقية باللغات المتاحة. يأتي البحث بالمرشحات في مرحلة لاحقة.'],
  'Each decision shows its numbered paragraphs, the decisions it cites, and the articles of the Charter it applies. A citation opens the cited paragraph in place.' => [
    'fr' => "Chaque décision affiche ses paragraphes numérotés, les décisions qu'elle cite et les articles de la Charte qu'elle applique. Une citation ouvre le paragraphe cité sur place.",
    'pt-pt' => 'Cada decisão mostra os seus parágrafos numerados, as decisões que cita e os artigos da Carta que aplica. Uma citação abre o parágrafo citado no mesmo lugar.',
    'ar' => 'يعرض كل قرار فقراته المرقمة والقرارات التي يستشهد بها ومواد الميثاق التي يطبقها. تفتح الإحالة الفقرة المستشهد بها في مكانها.'],
  'Every recommendation the Commission made in the sample documents, with who it is addressed to. Each links back to its source document.' => [
    'fr' => "Toutes les recommandations formulées par la Commission dans les documents de l'échantillon, avec leurs destinataires. Chacune renvoie à son document source.",
    'pt-pt' => 'Todas as recomendações feitas pela Comissão nos documentos da amostra, com os seus destinatários. Cada uma remete para o documento de origem.',
    'ar' => 'كل توصية أصدرتها اللجنة في وثائق العينة، مع الجهة الموجهة إليها. وترتبط كل توصية بوثيقتها المصدر.'],
];

// 1. Strings in code.
$storage = \Drupal::service('locale.storage');
$n = 0;
foreach ($T as $src => $tr) {
  $s = $storage->findString(['source' => $src, 'context' => '']) ?: $storage->createString(['source' => $src, 'context' => ''])->save();
  foreach ($tr as $lc => $text) {
    $storage->createTranslation(['lid' => $s->lid, 'language' => $lc, 'translation' => $text])->setCustomized(TRUE)->save();
    $n++;
  }
}
print "code strings: $n translations\n";

// 2. Strings in the list pages' configuration.
$lm = \Drupal::languageManager();
foreach (['achpr_library', 'achpr_news', 'achpr_decisions', 'achpr_recommendations'] as $vid) {
  $name = "views.view.$vid";
  $data = \Drupal::config($name)->getRawData();
  foreach (['fr', 'pt-pt', 'ar'] as $lc) {
    $override = $lm->getLanguageConfigOverride($lc, $name);
    $override->delete();
    $override = $lm->getLanguageConfigOverride($lc, $name);
    $walk = function ($arr, $path) use (&$walk, $T, $lc, $override) {
      foreach ($arr as $k => $v) {
        $p = $path === '' ? (string) $k : "$path.$k";
        if (is_array($v)) {
          $walk($v, $p);
        }
        elseif (is_string($v) && in_array($k, ['title', 'label', 'caption', 'submit_button', 'reset_button_label', 'content'], TRUE)) {
          $plain = trim(strip_tags($v));
          if (isset($T[$plain][$lc])) {
            $override->set($p, str_replace($plain, $T[$plain][$lc], $v));
          }
        }
      }
    };
    $walk(['label' => $data['label'], 'display' => $data['display']], '');
    $override->save();
  }
}
print "list pages: overrides saved for fr, pt-pt, ar\n";
\Drupal::service('cache.render')->invalidateAll();
