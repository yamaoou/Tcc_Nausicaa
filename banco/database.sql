-- =====================================================
-- BANCO DE DADOS NAUSICAA  (importe este arquivo inteiro)
-- Recria as tabelas do zero e já carrega o conteúdo do site.
-- ATENÇÃO: apaga o que existir nessas tabelas.
--
-- Normalização (resumo):
--   1FN: nada de listas dentro de um campo -> séculos e fontes têm tabelas próprias
--   2FN: guerras_seculos tem chave composta e nenhum outro campo
--   3FN: o nome da categoria fica só em "categorias"; obras guarda apenas id_categoria
-- =====================================================

CREATE DATABASE IF NOT EXISTS nausicaa
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE nausicaa;
SET NAMES utf8mb4;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS resultados;
DROP TABLE IF EXISTS alternativas;
DROP TABLE IF EXISTS perguntas;
DROP TABLE IF EXISTS quizzes;
DROP TABLE IF EXISTS videos;
DROP TABLE IF EXISTS fontes;
DROP TABLE IF EXISTS guerras_seculos;
DROP TABLE IF EXISTS obras;
DROP TABLE IF EXISTS categorias;
DROP TABLE IF EXISTS seculos;
DROP TABLE IF EXISTS guerras;
DROP TABLE IF EXISTS usuarios;
SET FOREIGN_KEY_CHECKS = 1;

-- USUARIOS (o primeiro cadastrado vira administrador)
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL,
    tipo ENUM('admin', 'usuario') NOT NULL DEFAULT 'usuario',
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- SECULOS (id = o próprio número do século)
CREATE TABLE seculos (
    id INT PRIMARY KEY,
    nome VARCHAR(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- GUERRAS (acervo de conflitos do site)
--   texto: parágrafos separados por uma linha em branco
CREATE TABLE guerras (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(150) NOT NULL,
    titulo VARCHAR(200) NULL,
    periodo VARCHAR(100) NULL,
    descricao TEXT NULL,
    causas TEXT NULL,
    consequencias TEXT NULL,
    texto MEDIUMTEXT NULL,
    imagem VARCHAR(500) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- GUERRAS x SECULOS (N:N: uma guerra pode atravessar dois séculos)
CREATE TABLE guerras_seculos (
    id_guerra INT NOT NULL,
    id_seculo INT NOT NULL,
    PRIMARY KEY (id_guerra, id_seculo),
    FOREIGN KEY (id_guerra) REFERENCES guerras(id) ON DELETE CASCADE,
    FOREIGN KEY (id_seculo) REFERENCES seculos(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- FONTES (1:N: várias fontes por guerra)
CREATE TABLE fontes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_guerra INT NOT NULL,
    titulo VARCHAR(300) NOT NULL,
    url VARCHAR(500) NOT NULL,
    ordem INT NOT NULL DEFAULT 0,
    FOREIGN KEY (id_guerra) REFERENCES guerras(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- VIDEOS (sem guerra vinculada = vídeo da página inicial)
CREATE TABLE videos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(150) NOT NULL,
    descricao TEXT NULL,
    url VARCHAR(500) NOT NULL,
    id_guerra INT NULL,
    FOREIGN KEY (id_guerra) REFERENCES guerras(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- CATEGORIAS das obras (slug = identificador usado nos filtros do site)
CREATE TABLE categorias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(50) NOT NULL UNIQUE,
    nome VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- OBRAS (1:N com categorias; não dá para apagar uma categoria que tenha obras)
CREATE TABLE obras (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(150) NOT NULL,
    autor VARCHAR(150) NULL,
    id_categoria INT NOT NULL,
    ano VARCHAR(30) NULL,
    descricao TEXT NULL,
    imagem VARCHAR(500) NULL,
    link VARCHAR(500) NULL,
    FOREIGN KEY (id_categoria) REFERENCES categorias(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- QUIZZES
CREATE TABLE quizzes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(150) NOT NULL,
    descricao TEXT NULL,
    id_guerra INT NULL,
    FOREIGN KEY (id_guerra) REFERENCES guerras(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- PERGUNTAS (id_guerra = tema do botão "Saiba mais")
CREATE TABLE perguntas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_quiz INT NOT NULL,
    id_guerra INT NULL,
    enunciado TEXT NOT NULL,
    explicacao TEXT NULL,
    FOREIGN KEY (id_quiz) REFERENCES quizzes(id) ON DELETE CASCADE,
    FOREIGN KEY (id_guerra) REFERENCES guerras(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ALTERNATIVAS
CREATE TABLE alternativas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_pergunta INT NOT NULL,
    texto TEXT NOT NULL,
    correta TINYINT(1) NOT NULL DEFAULT 0,
    FOREIGN KEY (id_pergunta) REFERENCES perguntas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- RESULTADOS (pontuação de cada usuário logado nos quizzes)
CREATE TABLE resultados (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL,
    id_quiz INT NOT NULL,
    pontuacao INT NOT NULL,
    total_perguntas INT NOT NULL,
    data_realizacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (id_quiz) REFERENCES quizzes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- CONTEÚDO INICIAL (o mesmo que estava no dados.js)
-- =====================================================

INSERT INTO seculos (id, nome) VALUES (20, 'XX'), (21, 'XXI');

-- CATEGORIAS
INSERT INTO categorias (id, slug, nome) VALUES (1, 'filmes', 'Filmes e documentários');
INSERT INTO categorias (id, slug, nome) VALUES (2, 'animacao', 'Animação');
INSERT INTO categorias (id, slug, nome) VALUES (3, 'livros', 'Livros de história');
INSERT INTO categorias (id, slug, nome) VALUES (4, 'relatos', 'Relatos e memória');
INSERT INTO categorias (id, slug, nome) VALUES (5, 'paz', 'Paz e direitos humanos');
INSERT INTO categorias (id, slug, nome) VALUES (6, 'filosofia', 'Filosofia');
INSERT INTO categorias (id, slug, nome) VALUES (7, 'sociedade', 'Política, economia e sociedade');

-- GUERRAS (id 1 = a1 no site, id 2 = a2, ...)
INSERT INTO guerras (id, nome, titulo, periodo, descricao, texto, imagem) VALUES (1, 'Primeira Guerra Mundial', 'Primeira Guerra Mundial', '1914-1918', 'Conflito global entre a Tríplice Aliança e a Tríplice Entente que redesenhou o mapa político da Europa e do Oriente Médio.', 'A Primeira Guerra Mundial opôs a Tríplice Aliança (Alemanha, Áustria-Hungria e Itália) à Tríplice Entente (França, Inglaterra e Rússia). O estopim foi o assassinato do arquiduque Francisco Ferdinando, da Áustria, em 28 de junho de 1914, e a declaração de guerra da Áustria-Hungria à Sérvia, em 28 de julho. As causas, porém, eram mais profundas: rivalidades e choques de interesses entre as potências europeias no início do século XX. O conflito se ampliou com a entrada de novos países; a Itália, por exemplo, mudou de lado em 1915.

Depois de uma fase inicial de movimentos rápidos, em 1914, a guerra se transformou em guerra de trincheiras, com batalhas longas e muito sangrentas. A de Verdun, em 1916, terminou com cerca de 550 mil baixas francesas e 450 mil alemãs, e a ofensiva do Somme começou em 1º de julho do mesmo ano. Em 1917, os Estados Unidos declararam guerra à Alemanha; a Rússia, abalada pela revolução, assinou um armistício e, em março de 1918, o Tratado de Brest-Litovsk com os alemães.

A Alemanha assinou o armistício em 11 de novembro de 1918. O Tratado de Versalhes, de 28 de junho de 1919, responsabilizou os alemães pela guerra e lhes impôs severas punições, o que gerou ressentimento e é apontado como um dos fatores que contribuíram para a ascensão do nazismo. Também foi criada a Liga das Nações, para que os países resolvessem seus conflitos pela diplomacia. As estimativas de mortos variam conforme a fonte, de 10 a 20 milhões de pessoas, incluindo milhões de civis.', 'img/worldwar1.webp');
INSERT INTO guerras (id, nome, titulo, periodo, descricao, texto, imagem) VALUES (2, 'Segunda Guerra Mundial', 'Segunda Guerra Mundial', '1939-1945', 'A guerra mais letal e destrutiva da história, travada entre as potências Aliadas e as do Eixo.', 'A Segunda Guerra Mundial começou em 1939 e terminou em 1945, e é considerada a guerra mais letal e destrutiva da história. Mais de cinquenta nações participaram, com mais de 100 milhões de soldados mobilizados. De um lado estavam as potências Aliadas, como Estados Unidos e Grã-Bretanha; do outro, as do Eixo, como Alemanha e Japão.

Antes da guerra, o mundo atravessava a Grande Depressão, com crise econômica, desemprego muito alto e inflação. Nesse cenário, Adolf Hitler foi nomeado chanceler da Alemanha em 1933, após vitórias eleitorais do Partido Nazista, e governou de forma absoluta até a sua morte, em abril de 1945.

Contra o Eixo formou-se a Grande Aliança entre Grã-Bretanha, Estados Unidos e União Soviética, decisiva para a vitória, embora os três países não compartilhassem os mesmos objetivos políticos nem concordassem sempre sobre como conduzir a guerra. A guerra também afetou civis longe dos campos de batalha: nos Estados Unidos, por exemplo, famílias de origem japonesa foram forçadas a deixar suas casas na costa oeste e a viver em centros de relocação cercados por arame farpado.', 'img/worldwar2.webp');
INSERT INTO guerras (id, nome, titulo, periodo, descricao, texto, imagem) VALUES (3, 'Holocausto', 'Holocausto', '1933–1945', 'Perseguição e assassinato sistemáticos de cerca de seis milhões de judeus europeus pelo regime nazista e seus colaboradores.', 'Segundo a Enciclopédia do Holocausto, do Museu Memorial do Holocausto dos Estados Unidos (USHMM), o Holocausto foi a perseguição e o assassinato sistemáticos de aproximadamente seis milhões de judeus europeus, patrocinados pelo regime nazista alemão e seus colaboradores. O fato também é chamado de Shoah, palavra hebraica que significa “catástrofe”. Ele começou em 1933, quando Adolf Hitler e o Partido Nazista chegaram ao poder na Alemanha.

Os nazistas acusaram falsamente os judeus de causar os problemas sociais, econômicos, políticos e culturais da Alemanha e de serem responsáveis pela derrota do país na Primeira Guerra Mundial. A perseguição avançou por etapas: em 1935, os judeus alemães perderam a cidadania; na noite de 9 para 10 de novembro de 1938, multidões atacaram propriedades de judeus em toda a Alemanha e milhares de pessoas foram presas. Depois vieram os guetos, os campos de concentração e, na chamada “solução final”, os campos de extermínio, como Auschwitz, Birkenau, Treblinka, Sobibor e Majdanek.

Os nazistas também perseguiram e mataram ciganos, homossexuais, pessoas com deficiência e opositores do regime. Não há um número exato de vítimas judias: pesquisas do Yad Vashem, o Centro Mundial de Memória do Holocausto, indicam entre cinco e seis milhões. Hoje, museus e datas de memória ensinam o que aconteceu com a esperança de ajudar a impedir que algo semelhante se repita.', 'img/holocaust.webp');
INSERT INTO guerras (id, nome, titulo, periodo, descricao, texto, imagem) VALUES (4, 'Guerra Fria', 'Guerra Fria', '1947-1991', 'Disputa política, econômica e ideológica entre Estados Unidos e União Soviética, sem confronto militar direto entre as duas potências.', 'A Guerra Fria foi um período de disputa política, econômica e ideológica entre dois blocos de países: os capitalistas, liderados pelos Estados Unidos, e os socialistas, liderados pela União Soviética. Começou após a Segunda Guerra Mundial, em 1947, quando o presidente Harry Truman afirmou que os EUA poderiam intervir para proteger a “liberdade dos povos” ameaçada em qualquer parte do mundo. Recebeu esse nome porque as duas potências nunca se enfrentaram diretamente em uma guerra. No mesmo ano, o Plano Marshall ofereceu ajuda econômica à Europa Ocidental, e os soviéticos responderam com o Kominform e, em 1949, com o Comecon. A divisão da Europa entre os dois blocos ficou conhecida como “cortina de ferro”.

Duas alianças militares foram formadas: a OTAN, em 1949, e o Pacto de Varsóvia, em 1955. As tensões aumentaram com a construção do Muro de Berlim, em 1961, que dividiu a cidade e se tornou o grande símbolo da época, e com a Crise dos Mísseis, em 1962, quando a tentativa soviética de instalar mísseis em Cuba levou os EUA a bloquear a ilha pelo mar. A crise foi resolvida por negociação: os soviéticos desistiram dos mísseis e, meses depois, os americanos retiraram os seus da Turquia. A disputa também marcou a Corrida Espacial, com o satélite soviético Sputnik, em 1957, e a chegada do homem à Lua pelos americanos, em 1969.

A queda do Muro de Berlim, em 1989, simbolizou o enfraquecimento dos regimes socialistas do Leste Europeu; as duas Alemanhas foram unificadas em outubro de 1990. O fim da Guerra Fria costuma ser marcado pela dissolução da União Soviética, em 1991, da qual surgiram quinze novos países. Entre os resquícios do período estão a separação entre as Coreias do Norte e do Sul e a tensão nas relações entre Rússia e Estados Unidos.', 'img/coldwar.webp');
INSERT INTO guerras (id, nome, titulo, periodo, descricao, texto, imagem) VALUES (5, '11 de Setembro', 'Atentados de 11 de Setembro', '2001', 'Série de atentados da Al-Qaeda em território norte-americano que deixou 2.996 mortos e deu origem à chamada “guerra ao terror”.', 'Em 11 de setembro de 2001, a organização Al-Qaeda realizou um grande atentado dentro do território dos Estados Unidos, que deixou 2.996 mortos. O episódio marcou profundamente o início do século XXI e mudou a política externa e de segurança de vários países.

O governo de George W. Bush respondeu com a chamada “guerra ao terror”. Em outubro de 2001, tropas lideradas pelos Estados Unidos invadiram o Afeganistão, onde o regime do Talibã havia dado abrigo à Al-Qaeda. A guerra durou cerca de 20 anos e terminou em 2021, com a retirada das tropas norte-americanas e o rápido retorno do Talibã ao poder.

Em 2003, os Estados Unidos também invadiram o Iraque. As justificativas apresentadas, como supostas ligações de Saddam Hussein com os atentados e a existência de armas de destruição em massa, mostraram-se falsas. Segundo o projeto Cost of War, citado em reportagem da DW, os vinte anos de “guerra ao terror” custaram apenas aos Estados Unidos cerca de oito trilhões de dólares.', 'img/setembro.webp');
INSERT INTO guerras (id, nome, titulo, periodo, descricao, texto, imagem) VALUES (6, 'Primavera Árabe', 'Primavera Árabe', '2010–2012', 'Uma onda de protestos e revoltas políticas em países árabes.', 'A Primavera Árabe foi uma série de protestos de rua nos países árabes do norte da África e do Oriente Médio, a partir de 2010. O cenário era de repressão, descontentamento popular, perda de direitos fundamentais, altos níveis de desemprego, corrupção e pobreza. Os protestos começaram na Tunísia, após a morte de Mohamed Bouazizi, um vendedor ambulante que ateou fogo ao próprio corpo em 17 de dezembro de 2010 para protestar contra o confisco de seus bens de trabalho pelas autoridades. O ditador Zine El Abidin Ben Ali deixou o poder depois de mais de duas décadas.

A revolta influenciou outros países, como Argélia, Líbia, Jordânia, Iêmen, Egito, Síria, Iraque e Bahrein. No Egito, jovens usaram as redes sociais para pedir o fim do regime de Hosni Mubarak, que governava havia cerca de 30 anos, e cerca de um milhão de pessoas se concentraram na Praça Tahrir, no Cairo. Os movimentos reivindicavam justiça, democracia, direitos humanos, dignidade e liberdade em relação aos abusos policiais.

Como os meios de comunicação tradicionais eram censurados e controlados pelos governos, as redes sociais se tornaram o principal canal para divulgar informações e mobilizar pessoas, com protagonismo dos jovens. Os desdobramentos foram diferentes em cada país, e o tema segue sendo estudado por pesquisadores.', 'img/primavera.webp');
INSERT INTO guerras (id, nome, titulo, periodo, descricao, texto, imagem) VALUES (7, 'Questão Palestina', 'Questão Palestina', 'Final do século XIX–atualidade', 'Um conflito histórico envolvendo território, autodeterminação e direitos nacionais.', 'A questão palestina possui raízes no final do século XIX e envolve disputas territoriais e nacionais. Entre 1920 e 1948, a Palestina esteve sob o Mandato Britânico. Em 1947, após o Holocausto, a Assembleia Geral da ONU aprovou um plano de partilha que previa dois Estados, um judeu e um árabe, com Jerusalém sob controle internacional. A Agência Judaica aceitou o plano; a Liga Árabe o rejeitou. Estudiosos lembram ainda que os palestinos não foram consultados.

Em 14 de maio de 1948, David Ben-Gurion proclamou o Estado de Israel, e começou a guerra árabe-israelense. Ao fim dela, Israel controlava cerca de 40% da área que o plano da ONU havia destinado ao Estado árabe. O êxodo palestino durante e depois da guerra é chamado de Nakba, palavra árabe que significa “catástrofe”: estima-se que cerca de 700 mil palestinos tenham sido deslocados. Em dezembro de 1948, a ONU aprovou a Resolução 194, que reconhece aos refugiados o direito de retornar, e criou depois a UNRWA para assistir essa população.

Nas décadas seguintes, a causa palestina foi tratada sobretudo por países árabes vizinhos, até a criação da Organização para a Libertação da Palestina (OLP), na década de 1960. Hoje, a maioria dos moradores da Faixa de Gaza é formada por refugiados ou descendentes de refugiados de 1948. A criação de Israel e a Nakba redefiniram o mapa político, étnico, religioso e nacional da região e continuam a influenciar a geopolítica do Oriente Médio.', 'img/palestina.webp');
INSERT INTO guerras (id, nome, titulo, periodo, descricao, texto, imagem) VALUES (8, 'Guerra na Ucrânia', 'Guerra na Ucrânia', '2014–atualidade', 'Conflito iniciado em 2014 e ampliado com a invasão russa em grande escala em 2022.', 'Rússia e Ucrânia têm uma herança comum de mais de mil anos, que remonta à Rússia de Kiev, considerada o berço dos dois países. Ao longo dos séculos, porém, a Ucrânia foi invadida e dividida por potências rivais. Parte do território passou ao Império Russo e, depois, houve políticas de russificação que proibiram o uso e o estudo da língua ucraniana. Após a revolução de 1917 e uma guerra civil, o país foi absorvido pela União Soviética em 1922. No início da década de 1930, a coletivização das fazendas promovida por Stalin causou uma grande fome, o Holodomor, que matou milhões de ucranianos. A Ucrânia tornou-se independente em 1991, com o fim da URSS, mas permaneceu dividida entre quem tem laços mais fortes com a Rússia, sobretudo no leste, e quem se volta ao Ocidente.

A fase contemporânea do conflito começou em 2014. Depois que o governo ucraniano, sob pressão de Moscou, abandonou um acordo para fortalecer os laços com a União Europeia, a violência tomou conta da Praça Maidan, em Kiev. A Rússia ocupou e anexou a Crimeia e uma revolta separatista no Donbass levou à declaração das Repúblicas Populares de Donetsk e Lugansk, apoiadas e depois reconhecidas pela Rússia.

Em 24 de fevereiro de 2022, a Rússia iniciou uma invasão em grande escala, que chamou de “operação militar especial”. A ONU considerou o ataque uma violação da integridade territorial e da soberania da Ucrânia, e a Assembleia Geral aprovou, em 2 de março de 2022, uma resolução de condenação por 141 votos a favor, 5 contra e 35 abstenções. Até fevereiro de 2023, a ONU registrava mais de 14 milhões de pessoas em fuga, na pior crise de refugiados na Europa desde a Segunda Guerra Mundial. Os números de vítimas e deslocados mudam com o tempo; consulte as fontes para dados atualizados.', 'img/ucrania.webp');

-- GUERRAS x SECULOS
INSERT INTO guerras_seculos (id_guerra, id_seculo) VALUES (1, 20);
INSERT INTO guerras_seculos (id_guerra, id_seculo) VALUES (2, 20);
INSERT INTO guerras_seculos (id_guerra, id_seculo) VALUES (3, 20);
INSERT INTO guerras_seculos (id_guerra, id_seculo) VALUES (4, 20);
INSERT INTO guerras_seculos (id_guerra, id_seculo) VALUES (5, 21);
INSERT INTO guerras_seculos (id_guerra, id_seculo) VALUES (6, 21);
INSERT INTO guerras_seculos (id_guerra, id_seculo) VALUES (7, 20);
INSERT INTO guerras_seculos (id_guerra, id_seculo) VALUES (7, 21);
INSERT INTO guerras_seculos (id_guerra, id_seculo) VALUES (8, 21);

-- FONTES
INSERT INTO fontes (id_guerra, titulo, url, ordem) VALUES (1, 'Library of Congress — Timeline (1914–1921), Stars and Stripes', 'https://www.loc.gov/collections/stars-and-stripes/articles-and-essays/a-world-at-war/timeline-1914-1921/', 1);
INSERT INTO fontes (id_guerra, titulo, url, ordem) VALUES (1, 'Toda Matéria — Primeira Guerra Mundial (1914-1918): o que foi, as causas e consequências', 'https://www.todamateria.com.br/primeira-guerra-mundial/', 2);
INSERT INTO fontes (id_guerra, titulo, url, ordem) VALUES (1, 'Toda Matéria — Consequências da Primeira Guerra Mundial', 'https://www.todamateria.com.br/consequencias-da-primeira-guerra-mundial/', 3);
INSERT INTO fontes (id_guerra, titulo, url, ordem) VALUES (1, 'Brasil Escola/PreparaENEM — Primeira Guerra Mundial', 'https://www.preparaenem.com/amp/historia/primeira-guerra-mundial.htm', 4);
INSERT INTO fontes (id_guerra, titulo, url, ordem) VALUES (2, 'The National WWII Museum — Explore WWII History', 'https://www.nationalww2museum.org/students-teachers/student-resources/explore-wwii-history', 1);
INSERT INTO fontes (id_guerra, titulo, url, ordem) VALUES (2, 'The National WWII Museum — The Big Three', 'https://www.nationalww2museum.org/war/articles/big-three', 2);
INSERT INTO fontes (id_guerra, titulo, url, ordem) VALUES (2, 'The National WWII Museum — How Did Adolf Hitler Happen?', 'https://www.nationalww2museum.org/war/articles/how-did-adolf-hitler-happen', 3);
INSERT INTO fontes (id_guerra, titulo, url, ordem) VALUES (2, 'The National WWII Museum — High School Life at Rohwer War Relocation Center', 'https://www.nationalww2museum.org/war/articles/high-school-life-rohwer-war-relocation-center', 4);
INSERT INTO fontes (id_guerra, titulo, url, ordem) VALUES (3, 'National Geographic Brasil — O que foi o Holocausto e por que existe uma data para lembrar o que aconteceu?', 'https://www.nationalgeographicbrasil.com/historia/2024/01/o-que-foi-o-holocausto-e-por-que-existe-uma-data-para-lembrar-o-que-aconteceu', 1);
INSERT INTO fontes (id_guerra, titulo, url, ordem) VALUES (3, 'USHMM — Enciclopédia do Holocausto: O que foi o Holocausto?', 'https://encyclopedia.ushmm.org/content/pt-br/article/introduction-to-the-holocaust', 2);
INSERT INTO fontes (id_guerra, titulo, url, ordem) VALUES (3, 'Secretaria de Educação de Santo Antônio de Pádua (RJ) — O Holocausto (adaptado da Britannica Escola)', 'https://seceducacao.padua.rj.gov.br/wp-content/uploads/2021/08/Historia.9ano.pdf', 3);
INSERT INTO fontes (id_guerra, titulo, url, ordem) VALUES (3, 'Vestibulando Web — Holocausto: o que foi?', 'https://www.vestibulandoweb.com.br/historia/holocausto/amp/', 4);
INSERT INTO fontes (id_guerra, titulo, url, ordem) VALUES (4, 'Toda Matéria — Guerra Fria: o que foi, suas causas e consequências (resumo)', 'https://www.todamateria.com.br/guerra-fria/', 1);
INSERT INTO fontes (id_guerra, titulo, url, ordem) VALUES (5, 'História do Mundo — Guerra do Afeganistão de 2001', 'https://www.historiadomundo.com.br/idade-contemporanea/guerra-do-afeganistao-de-2001.htm', 1);
INSERT INTO fontes (id_guerra, titulo, url, ordem) VALUES (5, 'Vestibulando Web — Guerra do Afeganistão (2001–2021)', 'https://www.vestibulandoweb.com.br/historia/guerra-do-afeganistao-2001-2021/amp/', 2);
INSERT INTO fontes (id_guerra, titulo, url, ordem) VALUES (5, 'DW (reproduzido pelo Jornal Grande Bahia) — 11 de Setembro de 2001: a “guerra ao terror” e as consequências para o mundo', 'https://jornalgrandebahia.com.br/?p=925153', 3);
INSERT INTO fontes (id_guerra, titulo, url, ordem) VALUES (5, 'Faculdade Damas — Guerra global ao terror: as mudanças no fenômeno da guerra e no sistema internacional pós 11 de Setembro', 'https://revistas.faculdadedamas.edu.br/index.php/academico/article/download/885/710/3031', 4);
INSERT INTO fontes (id_guerra, titulo, url, ordem) VALUES (6, 'FFLCH-USP — Primavera Árabe (entrevista com Denise Bazzan, Hoje na História, 2023)', 'https://www.fflch.usp.br/50927', 1);
INSERT INTO fontes (id_guerra, titulo, url, ordem) VALUES (6, 'BAZZAN, Denise. Primavera árabe: a força da disseminação da informação pelo meio digital e sua forma de construção de sentido (dissertação, USP)', 'https://teses.usp.br/teses/disponiveis/8/8159/tde-18052015-170048/pt-br.php', 2);
INSERT INTO fontes (id_guerra, titulo, url, ordem) VALUES (7, 'BBC News Brasil (republicado pela IstoÉ) — O que foi a Nakba palestina e por que ela é importante', 'https://istoe.com.br/o-que-foi-a-nakba-palestina-e-por-que-ela-e-importante', 1);
INSERT INTO fontes (id_guerra, titulo, url, ordem) VALUES (7, 'Poder360 — Entenda o que foi a Nakba, a “catástrofe” palestina', 'https://www.poder360.com.br/historia/entenda-o-que-foi-a-nakba-a-catastrofe-palestina/', 2);
INSERT INTO fontes (id_guerra, titulo, url, ordem) VALUES (7, 'Brasil de Fato — O que foi a Nakba palestina e por que ela é importante', 'https://www.brasildefato.com.br/2023/05/15/o-que-foi-a-nakba-palestina-e-por-que-ela-e-importante', 3);
INSERT INTO fontes (id_guerra, titulo, url, ordem) VALUES (7, 'IHU Unisinos — Entenda o que foi a Nakba, a catástrofe do povo palestino', 'https://ihu.unisinos.br/634202', 4);
INSERT INTO fontes (id_guerra, titulo, url, ordem) VALUES (7, 'Vestibulando Web — Partilha da Palestina: contexto e resumo', 'https://www.vestibulandoweb.com.br/geografia/partilha-da-palestina/amp/', 5);
INSERT INTO fontes (id_guerra, titulo, url, ordem) VALUES (8, 'National Geographic Brasil — Rússia e Ucrânia: a complicada história que conecta (e divide) os dois países', 'https://www.nationalgeographicbrasil.com/historia/2022/02/russia-e-ucrania-a-complicada-historia-que-conecta-e-divide-os-dois-paises', 1);
INSERT INTO fontes (id_guerra, titulo, url, ordem) VALUES (8, 'UNRIC — A ONU e a guerra na Ucrânia', 'https://unric.org/pt/a-onu-e-a-guerra-na-ucrania/', 2);
INSERT INTO fontes (id_guerra, titulo, url, ordem) VALUES (8, 'UNRIC — Assembleia Geral repudia ofensiva militar da Rússia à Ucrânia', 'https://unric.org/pt/assembleia-geral-repudia-ofensiva-militar-da-russia-a-ucrania/', 3);
INSERT INTO fontes (id_guerra, titulo, url, ordem) VALUES (8, 'Notícias ao Minuto — AG da ONU terá sessão especial para assinalar 1 ano de guerra na Ucrânia', 'https://www.noticiasaominuto.com/mundo/2196958/ag-da-onu-tera-sessao-especial-para-assinalar-1-ano-de-guerra-na-ucrania', 4);

-- OBRAS (id = número do id antigo: o11 -> 11)
INSERT INTO obras (id, titulo, autor, id_categoria, ano, descricao, imagem, link) VALUES (1, 'A Lista de Schindler', 'Steven Spielberg', 1, '1993', 'Drama sobre um empresário alemão que salva mais de mil judeus durante o Holocausto.', 'https://filmartgallery.com/cdn/shop/products/Schindlers-List-Vintage-Movie-Poster-Original_63433963_5000x.jpg?v=1771934261', NULL);
INSERT INTO obras (id, titulo, autor, id_categoria, ano, descricao, imagem, link) VALUES (2, 'Dr. Fantástico', 'Stanley Kubrick', 1, '1964', 'Sátira sobre o medo de uma guerra nuclear no auge da Guerra Fria.', 'https://sothebys-md.brightspotcdn.com/dims4/default/68eb9b7/2147483647/strip/true/crop/2400x2400%2B0%2B0/resize/800x800%21/quality/90/?url=http%3A%2F%2Fsothebys-brightspot.s3.amazonaws.com%2Fmedia-desk%2Fc6%2F22%2F54e9fed8400d8f383ab541dff1a0%2Fdr-strangelove.jpg', NULL);
INSERT INTO obras (id, titulo, autor, id_categoria, ano, descricao, imagem, link) VALUES (11, 'Nada de Novo no Front', 'Edward Berger', 1, '2022', 'Adaptação do romance de Erich Maria Remarque sobre jovens soldados alemães nas trincheiras da Primeira Guerra Mundial.', 'https://br.web.img3.acsta.net/pictures/22/10/20/16/25/1413867.jpg', NULL);
INSERT INTO obras (id, titulo, autor, id_categoria, ano, descricao, imagem, link) VALUES (13, 'Um Homem com uma Câmera', 'Dziga Vertov', 1, '1929', 'Documentário experimental soviético, sem atores nem roteiro, que registra a vida urbana e reflete sobre o próprio cinema.', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcRKDDZMvLvrfeyvIoKCnMYxhkQRDsQopQ5FxJlh0BF5LFx0nHa0oz3Cx7Y&s=10', NULL);
INSERT INTO obras (id, titulo, autor, id_categoria, ano, descricao, imagem, link) VALUES (14, 'Cabra Marcado para Morrer', 'Eduardo Coutinho', 1, '1984', 'Documentário que retoma um filme interrompido pelo golpe de 1964 e reencontra, anos depois, camponeses e familiares de uma liderança assassinada.', 'https://upload.wikimedia.org/wikipedia/pt/9/9c/Cabra-marcado-para-morrer-poster03.png?utm_source=pt.wikipedia.org&utm_campaign=index&utm_content=original', NULL);
INSERT INTO obras (id, titulo, autor, id_categoria, ano, descricao, imagem, link) VALUES (15, 'O Agente Secreto', 'Kleber Mendonça Filho', 1, '2025', 'Thriller ambientado no Brasil de 1977, durante a ditadura militar.', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSrQwOwDP6kUqpogZIPHS86aa9hGFmq0TBeldhx_N-XHyhKKSsj2TbqLrdY&s=10', NULL);
INSERT INTO obras (id, titulo, autor, id_categoria, ano, descricao, imagem, link) VALUES (16, 'Terra em Transe', 'Glauber Rocha', 1, '1967', 'Filme do Cinema Novo sobre intelectuais, poder e política em um país imaginário, feito logo após o golpe de 1964.', 'https://upload.wikimedia.org/wikipedia/pt/e/e8/Terra_em_Transe_cartaz.png?utm_source=pt.wikipedia.org&utm_campaign=index&utm_content=original', NULL);
INSERT INTO obras (id, titulo, autor, id_categoria, ano, descricao, imagem, link) VALUES (17, 'Ainda Estou Aqui', 'Walter Salles', 1, '2024', 'Drama sobre a família de Rubens Paiva, desaparecido durante a ditadura militar, e a luta de sua esposa, Eunice, por respostas.', 'https://thumb.wikimedia.org/wikipedia/pt/thumb/5/57/Ainda_Estou_Aqui_2024_poster.jpg/250px-Ainda_Estou_Aqui_2024_poster.jpg?utm_source=pt.wikipedia.org&utm_campaign=parser&utm_content=thumbnail', NULL);
INSERT INTO obras (id, titulo, autor, id_categoria, ano, descricao, imagem, link) VALUES (18, 'O Espelho (Zerkalo)', 'Andrei Tarkovski', 1, '1975', 'Filme soviético de estrutura poética que mistura memória, infância e a história da União Soviética, incluindo a Segunda Guerra.', 'https://a.ltrbxd.com/resized/film-poster/5/1/0/6/4/51064-mirror-0-600-0-900-crop.jpg?v=88898b6c6e', NULL);
INSERT INTO obras (id, titulo, autor, id_categoria, ano, descricao, imagem, link) VALUES (19, 'Deus e o Diabo na Terra do Sol', 'Glauber Rocha', 1, '1964', 'Clássico do Cinema Novo sobre fé, miséria e violência no sertão nordestino.', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcR3Ik56G2volx1Cvb9V34MQSCH1_DgV0eDufUG3w8zUXD9nXGtFvf64PJGC&s=10', NULL);
INSERT INTO obras (id, titulo, autor, id_categoria, ano, descricao, imagem, link) VALUES (3, 'Túmulo dos Vagalumes', 'Isao Takahata', 2, '1988', 'Animação do Studio Ghibli sobre dois irmãos que tentam sobreviver no Japão, no fim da Segunda Guerra Mundial.', 'https://www.papodecinema.com.br/wp-content/uploads/2015/11/20260728-tumulo-dos-vagalumes.webp', NULL);
INSERT INTO obras (id, titulo, autor, id_categoria, ano, descricao, imagem, link) VALUES (4, 'Nausicaä do Vale do Vento', 'Hayao Miyazaki', 2, '1984', 'Fábula sobre um mundo devastado por uma guerra, em que uma jovem princesa busca a convivência entre humanos e natureza.', 'https://upload.wikimedia.org/wikipedia/pt/1/19/Kaze_no_Tani_no_Naushika_p%C3%B4ster.png?utm_source=pt.wikipedia.org&utm_campaign=index&utm_content=original', NULL);
INSERT INTO obras (id, titulo, autor, id_categoria, ano, descricao, imagem, link) VALUES (5, 'A Era dos Extremos: o breve século XX', 'Eric Hobsbawm', 3, '1994', 'Panorama do século XX, de 1914 a 1991, das guerras mundiais ao fim da União Soviética.', 'https://m.media-amazon.com/images/I/91o3JzC8hnL._AC_UF1000,1000_QL80_.jpg', NULL);
INSERT INTO obras (id, titulo, autor, id_categoria, ano, descricao, imagem, link) VALUES (6, 'Os Canhões de Agosto', 'Barbara W. Tuchman', 3, '1962', 'Relato dos primeiros dias da Primeira Guerra Mundial e das decisões que levaram ao conflito.', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQ1xffEnvQIOVk9wXo6spYkLxer9qlhiUugwdSkgGpDot35QlkoKRJnfDk&s=10', NULL);
INSERT INTO obras (id, titulo, autor, id_categoria, ano, descricao, imagem, link) VALUES (12, 'Origens do Totalitarismo', 'Hannah Arendt', 3, '1951', 'Estudo sobre o antissemitismo, o imperialismo e os regimes totalitários do século XX, como o nazismo e o stalinismo.', 'https://http2.mlstatic.com/D_NQ_NP_823305-MLA111707391058_062026-O.webp', NULL);
INSERT INTO obras (id, titulo, autor, id_categoria, ano, descricao, imagem, link) VALUES (20, 'Eichmann em Jerusalém', 'Hannah Arendt', 3, '1963', 'Reportagem e reflexão sobre o julgamento de um dos organizadores do Holocausto e sobre a ideia de “banalidade do mal”.', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSG47E57EFS9vVm06OkjSeNgfKASctq3u0CdsW8eqQt9fj297bafFk0V8k&s=10', NULL);
INSERT INTO obras (id, titulo, autor, id_categoria, ano, descricao, imagem, link) VALUES (21, 'Utopia Autoritária Brasileira: como os militares ameaçam a democracia brasileira desde o nascimento da República até hoje', 'Carlos Fico', 3, '2025', 'Historiador examina as intervenções militares na política brasileira, da Proclamação da República aos dias atuais.', 'https://m.media-amazon.com/images/I/91H+fKP-NkL.jpg', NULL);
INSERT INTO obras (id, titulo, autor, id_categoria, ano, descricao, imagem, link) VALUES (22, 'O Povo Brasileiro: a formação e o sentido do Brasil', 'Darcy Ribeiro', 3, '1995', 'Interpretação da formação da sociedade brasileira a partir do encontro entre indígenas, europeus e africanos.', 'https://m.media-amazon.com/images/I/A1lPmAv2hEL._AC_UF1000,1000_QL80_.jpg', NULL);
INSERT INTO obras (id, titulo, autor, id_categoria, ano, descricao, imagem, link) VALUES (23, 'O Suícidio', 'Émile Durkheim', 7, '1897', 'Estudo sociológico pioneiro que analisa como fatores sociais e graus de integração (como egoísta, anômico e altruísta) influenciam uma taxa individual.', 'https://www.edipro.com.br/wp-content/uploads/2020/07/o-suicidio.jpg', NULL);
INSERT INTO obras (id, titulo, autor, id_categoria, ano, descricao, imagem, link) VALUES (7, 'O Diário de Anne Frank', 'Anne Frank', 4, '1947', 'Diário de uma menina judia que se escondeu dos nazistas na Holanda durante a Segunda Guerra Mundial.', 'https://m.media-amazon.com/images/I/81yKgdRQqHL._AC_UF1000,1000_QL80_.jpg', NULL);
INSERT INTO obras (id, titulo, autor, id_categoria, ano, descricao, imagem, link) VALUES (8, 'É Isto um Homem?', 'Primo Levi', 4, '1947', 'Testemunho de um sobrevivente sobre os dias no campo de concentração de Auschwitz.', 'https://m.media-amazon.com/images/I/71RG+XAvsgL._AC_UF1000,1000_QL80_.jpg', NULL);
INSERT INTO obras (id, titulo, autor, id_categoria, ano, descricao, imagem, link) VALUES (9, 'Declaração Universal dos Direitos Humanos', 'Organização das Nações Unidas', 5, '1948', 'Documento adotado pela Assembleia Geral da ONU que reúne 30 artigos sobre direitos de todas as pessoas.', 'https://brasil.un.org/sites/default/files/styles/publication_cover/public/2025-03/ONU_DeclaracaoUniversalDosDireitosHumanos_20250311_Capa.png?itok=jXv9a1BO', NULL);
INSERT INTO obras (id, titulo, autor, id_categoria, ano, descricao, imagem, link) VALUES (10, 'Declaração e Plano de Ação Integrado sobre Educação para a Paz, os Direitos Humanos e a Democracia', 'UNESCO', 5, '1995', 'Documento da UNESCO que defende a educação como caminho para a cultura de paz, a democracia e o respeito aos direitos humanos.', 'https://unesdoc.unesco.org/in/rest/Thumb/image?id=p%3A%3Ausmarcdef_0000388330_por&author=UNESCO&title=Recomenda%C3%A7%C3%A3o+sobre+a+Educa%C3%A7%C3%A3o+para+a+Paz%2C+os+Direitos+Humanos+e+o+Desenvolvimento+Sustent%C3%A1vel%3A+nota+explicativa&year=2026&publisher=UNESCO&TypeOfDocument=UnescoPhysicalDocument&mat=PGD&ct=true&size=512&isPhysical=1', 'https://prceu.usp.br/wp-content/uploads/2020/12/112874por.pdf');
INSERT INTO obras (id, titulo, autor, id_categoria, ano, descricao, imagem, link) VALUES (24, 'Por que a Guerra? (cartas entre Einstein e Freud)', 'Albert Einstein e Sigmund Freud', 5, '1933', 'Troca de cartas de 1932 em que os dois pensadores discutem se é possível evitar a guerra e por que os seres humanos a fazem.', 'https://m.media-amazon.com/images/I/81eQk8Vy1JL._UF1000,1000_QL80_.jpg', NULL);
INSERT INTO obras (id, titulo, autor, id_categoria, ano, descricao, imagem, link) VALUES (25, 'A República', 'Platão', 6, 'c. 380 a.C.', 'Diálogo sobre justiça, o Estado ideal e a educação dos governantes.', 'https://m.media-amazon.com/images/I/81KkahDyzgL.jpg', NULL);
INSERT INTO obras (id, titulo, autor, id_categoria, ano, descricao, imagem, link) VALUES (26, 'Apologia de Sócrates', 'Platão', 6, 'séc. IV a.C.', 'Relato da defesa de Sócrates no julgamento em que foi acusado de corromper os jovens e desrespeitar os deuses de Atenas.', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTT-l6IiWMJBUfqL456mrE7usz46WZVIfRFS7Iu0OcN9tZ_JO6Odc2L1Dw&s=10', NULL);
INSERT INTO obras (id, titulo, autor, id_categoria, ano, descricao, imagem, link) VALUES (27, 'Ética a Nicômaco', 'Aristóteles', 6, 'séc. IV a.C.', 'Obra sobre a virtude, a felicidade e a vida boa, base da ética ocidental.', 'https://m.media-amazon.com/images/I/61XlfMWYClL.jpg', NULL);
INSERT INTO obras (id, titulo, autor, id_categoria, ano, descricao, imagem, link) VALUES (28, 'Meditações Metafísicas', 'René Descartes', 6, '1641', 'Obra em que Descartes duvida de tudo o que pode ser posto em dúvida para buscar uma base segura para o conhecimento.', 'https://m.media-amazon.com/images/I/61RLystKLcL.jpg', NULL);
INSERT INTO obras (id, titulo, autor, id_categoria, ano, descricao, imagem, link) VALUES (29, 'Crítica da Razão Pura', 'Immanuel Kant', 6, '1781', 'Investiga os limites e as possibilidades do conhecimento humano.', 'https://m.media-amazon.com/images/I/51r6-SlCZbL._AC_UF1000,1000_QL80_.jpg', NULL);
INSERT INTO obras (id, titulo, autor, id_categoria, ano, descricao, imagem, link) VALUES (30, 'Fundamentação da Metafísica dos Costumes', 'Immanuel Kant', 6, '1785', 'Obra em que Kant formula os princípios da moral, incluindo o imperativo categórico.', 'https://m.media-amazon.com/images/I/61hYkIHipRL._UF1000,1000_QL80_.jpg', NULL);
INSERT INTO obras (id, titulo, autor, id_categoria, ano, descricao, imagem, link) VALUES (31, 'Assim Falou Zaratustra', 'Friedrich Nietzsche', 6, '1883–1885', 'Livro em forma de narrativa poética em que Nietzsche expõe ideias como a morte de Deus e o além-do-homem.', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTXwQ0-d8_n9p1hhSNCikJ5JoSdLXg7jmi0Hh1JY2dBNsUhAjQeeboeZMS5&s=10', NULL);
INSERT INTO obras (id, titulo, autor, id_categoria, ano, descricao, imagem, link) VALUES (32, 'Dialética do Esclarecimento', 'Theodor Adorno e Max Horkheimer', 6, '1947', 'Crítica à razão instrumental e à indústria cultural, escrita por filósofos da Escola de Frankfurt após a experiência do nazismo.', 'https://m.media-amazon.com/images/I/81KsgyyRXnL._AC_UF1000,1000_QL80_.jpg', NULL);
INSERT INTO obras (id, titulo, autor, id_categoria, ano, descricao, imagem, link) VALUES (33, 'O Mundo de Sofia', 'Jostein Gaarder', 6, '1991', 'Romance que apresenta a história da filosofia a uma adolescente, de forma acessível.', 'https://m.media-amazon.com/images/I/91U9VjiT-xL._AC_UF1000,1000_QL80_.jpg', NULL);
INSERT INTO obras (id, titulo, autor, id_categoria, ano, descricao, imagem, link) VALUES (34, 'A Sociedade do Cansaço', 'Byung-Chul Han', 6, '2010', 'Ensaio que argumenta que a sociedade atual, baseada no desempenho e na autoexploração, produz esgotamento.', 'https://m.media-amazon.com/images/I/615xknuR6CL.jpg', NULL);
INSERT INTO obras (id, titulo, autor, id_categoria, ano, descricao, imagem, link) VALUES (35, 'Infocracia: digitalização e a crise da democracia', 'Byung-Chul Han', 6, '2021', 'Ensaio sobre como o excesso de informação e os meios digitais afetam o debate público e a democracia.', 'https://m.media-amazon.com/images/I/61TwzjRQ0TL.jpg', NULL);
INSERT INTO obras (id, titulo, autor, id_categoria, ano, descricao, imagem, link) VALUES (36, 'O Príncipe', 'Nicolau Maquiavel', 7, '1532', 'Tratado político sobre como conquistar e manter o poder, escrito em 1513 e publicado postumamente.', 'https://m.media-amazon.com/images/I/81h4CdNxdgL.jpg', NULL);
INSERT INTO obras (id, titulo, autor, id_categoria, ano, descricao, imagem, link) VALUES (37, 'Do Contrato Social', 'Jean-Jacques Rousseau', 7, '1762', 'Obra que defende que a autoridade legítima nasce de um pacto entre os cidadãos e da vontade geral.', 'https://m.media-amazon.com/images/I/61fhwr5-QuL._AC_UF1000,1000_QL80_.jpg', NULL);
INSERT INTO obras (id, titulo, autor, id_categoria, ano, descricao, imagem, link) VALUES (38, 'A Riqueza das Nações', 'Adam Smith', 7, '1776', 'Obra fundadora da economia política clássica, sobre divisão do trabalho, mercado e riqueza.', 'https://m.media-amazon.com/images/I/A1gOjYoF-+L._AC_UF1000,1000_QL80_.jpg', NULL);
INSERT INTO obras (id, titulo, autor, id_categoria, ano, descricao, imagem, link) VALUES (39, 'A Ideologia Alemã', 'Karl Marx e Friedrich Engels', 7, '1846', 'Texto em que Marx e Engels expõem a concepção materialista da história. Escrito em 1846, só foi publicado integralmente no século XX.', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcS2EdoJI_QA0SOsXmC-QeWda8kZqFDNq5niLBVcoLaSOuWzPYJ5TYoQernU&s=10', NULL);
INSERT INTO obras (id, titulo, autor, id_categoria, ano, descricao, imagem, link) VALUES (40, 'O Capital', 'Karl Marx', 7, '1867', 'Análise crítica do capitalismo, do valor, do trabalho e da exploração.', 'https://m.media-amazon.com/images/I/71FXP9ye6xL.jpg', NULL);
INSERT INTO obras (id, titulo, autor, id_categoria, ano, descricao, imagem, link) VALUES (41, 'A Ética Protestante e o Espírito do Capitalismo', 'Max Weber', 7, '1904–1905', 'Estudo sobre a relação entre valores religiosos protestantes e o surgimento do capitalismo moderno.', 'https://m.media-amazon.com/images/I/71VmPTU32FL.jpg', NULL);
INSERT INTO obras (id, titulo, autor, id_categoria, ano, descricao, imagem, link) VALUES (42, 'Economia e Sociedade', 'Max Weber', 7, '1922', 'Obra central da sociologia de Weber, com conceitos como ação social, dominação e burocracia.', 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcQxoQ2WVAz1ZK69fML-ZQ8MYQ3aEGla7W-fOKvWx_oZTaOmDL_Leg83gk4&s=10', NULL);
INSERT INTO obras (id, titulo, autor, id_categoria, ano, descricao, imagem, link) VALUES (43, 'Mudança Estrutural da Esfera Pública', 'Jürgen Habermas', 7, '1962', 'Estudo histórico sobre o surgimento da esfera pública burguesa e sua transformação com a mídia de massa.', 'https://m.media-amazon.com/images/I/71t8EGFLUzL.jpg', NULL);
INSERT INTO obras (id, titulo, autor, id_categoria, ano, descricao, imagem, link) VALUES (44, 'Direita e Esquerda: razões e significados de uma distinção política', 'Norberto Bobbio', 7, '1994', 'Ensaio sobre o que distingue a direita da esquerda, com a igualdade como critério central.', 'https://m.media-amazon.com/images/I/81iG2jrXFWL._AC_UF1000,1000_QL80_.jpg', NULL);
INSERT INTO obras (id, titulo, autor, id_categoria, ano, descricao, imagem, link) VALUES (45, 'Alma no Olho', 'Zózimo Bulbul', 1, '1973', NULL, 'https://a.ltrbxd.com/resized/film-poster/2/5/4/3/4/3/254343-soul-in-the-eye-0-2000-0-3000-crop.jpg?v=9dc6cfca1a', NULL);
INSERT INTO obras (id, titulo, autor, id_categoria, ano, descricao, imagem, link) VALUES (46, 'Tempos Modernos', 'Charlie Chaplin', 1, '1936', NULL, 'https://a.ltrbxd.com/resized/film-poster/4/9/8/8/9/49889-modern-times-0-2000-0-3000-crop.jpg?v=4f248e6b54', NULL);
INSERT INTO obras (id, titulo, autor, id_categoria, ano, descricao, imagem, link) VALUES (47, 'A Idade da Terra', 'Glauber Rocha ', 1, '1980', NULL, 'https://a.ltrbxd.com/resized/film-poster/6/3/2/6/9/63269-the-age-of-the-earth-0-2000-0-3000-crop.jpg?v=e2b38324fc', NULL);
INSERT INTO obras (id, titulo, autor, id_categoria, ano, descricao, imagem, link) VALUES (48, 'Plataforma', 'Jia Zhangke', 1, '2000', NULL, 'https://a.ltrbxd.com/resized/film-poster/6/6/8/9/1/66891-platform-0-2000-0-3000-crop.jpg?v=ac5c78420d', NULL);

-- VIDEO DA PÁGINA INICIAL
INSERT INTO videos (id, titulo, descricao, url, id_guerra) VALUES (1, 'Vídeo de apresentação do projeto', NULL, 'https://youtu.be/rE_g1rjFdRQ?si=UX54lAxAXnN9Qoky', NULL);

-- QUIZ DA PÁGINA INICIAL
INSERT INTO quizzes (id, titulo, descricao, id_guerra) VALUES (1, 'Quiz da página inicial', 'Oito perguntas rápidas sobre os conflitos da biblioteca e sobre como resolvê-los.', NULL);
INSERT INTO perguntas (id, id_quiz, id_guerra, enunciado, explicacao) VALUES (1, 1, 1, 'Qual acontecimento foi o estopim da Primeira Guerra Mundial?', 'O assassinato do arquiduque, em 28 de junho de 1914, levou à declaração de guerra da Áustria-Hungria à Sérvia, mas as causas eram mais profundas: rivalidades entre as potências europeias.');
INSERT INTO alternativas (id_pergunta, texto, correta) VALUES (1, 'A invasão da Polônia', 0);
INSERT INTO alternativas (id_pergunta, texto, correta) VALUES (1, 'O assassinato do arquiduque Francisco Ferdinando', 1);
INSERT INTO alternativas (id_pergunta, texto, correta) VALUES (1, 'A queda do Muro de Berlim', 0);
INSERT INTO alternativas (id_pergunta, texto, correta) VALUES (1, 'O ataque a Pearl Harbor', 0);
INSERT INTO perguntas (id, id_quiz, id_guerra, enunciado, explicacao) VALUES (2, 1, 3, 'O Holocausto também é chamado de…', 'Shoah é a palavra hebraica para “catástrofe”. Nakba se refere ao êxodo palestino de 1948, e Holodomor à grande fome na Ucrânia soviética.');
INSERT INTO alternativas (id_pergunta, texto, correta) VALUES (2, 'Nakba', 0);
INSERT INTO alternativas (id_pergunta, texto, correta) VALUES (2, 'Holodomor', 0);
INSERT INTO alternativas (id_pergunta, texto, correta) VALUES (2, 'Shoah', 1);
INSERT INTO alternativas (id_pergunta, texto, correta) VALUES (2, 'Kominform', 0);
INSERT INTO perguntas (id, id_quiz, id_guerra, enunciado, explicacao) VALUES (3, 1, 4, 'Como a Crise dos Mísseis (1962) foi resolvida?', 'Os soviéticos desistiram de instalar mísseis em Cuba e, meses depois, os Estados Unidos retiraram os seus da Turquia.');
INSERT INTO alternativas (id_pergunta, texto, correta) VALUES (3, 'Por uma guerra nuclear limitada', 0);
INSERT INTO alternativas (id_pergunta, texto, correta) VALUES (3, 'Por negociação entre soviéticos e americanos', 1);
INSERT INTO alternativas (id_pergunta, texto, correta) VALUES (3, 'Pela invasão de Cuba', 0);
INSERT INTO alternativas (id_pergunta, texto, correta) VALUES (3, 'Pela intervenção da OTAN', 0);
INSERT INTO perguntas (id, id_quiz, id_guerra, enunciado, explicacao) VALUES (4, 1, 6, 'Em qual país começaram os protestos da Primavera Árabe?', 'Os protestos começaram na Tunísia, em dezembro de 2010, após a morte de Mohamed Bouazizi, e depois se espalharam por outros países.');
INSERT INTO alternativas (id_pergunta, texto, correta) VALUES (4, 'Egito', 0);
INSERT INTO alternativas (id_pergunta, texto, correta) VALUES (4, 'Síria', 0);
INSERT INTO alternativas (id_pergunta, texto, correta) VALUES (4, 'Líbia', 0);
INSERT INTO alternativas (id_pergunta, texto, correta) VALUES (4, 'Tunísia', 1);
INSERT INTO perguntas (id, id_quiz, id_guerra, enunciado, explicacao) VALUES (5, 1, 7, 'O que significa “Nakba”?', 'Nakba, palavra árabe para “catástrofe”, designa o êxodo palestino durante e depois da guerra de 1948.');
INSERT INTO alternativas (id_pergunta, texto, correta) VALUES (5, 'Catástrofe', 1);
INSERT INTO alternativas (id_pergunta, texto, correta) VALUES (5, 'Resistência', 0);
INSERT INTO alternativas (id_pergunta, texto, correta) VALUES (5, 'Acordo', 0);
INSERT INTO alternativas (id_pergunta, texto, correta) VALUES (5, 'Fronteira', 0);
INSERT INTO perguntas (id, id_quiz, id_guerra, enunciado, explicacao) VALUES (6, 1, 8, 'Quantos votos a favor teve, na Assembleia Geral da ONU, a resolução de março de 2022 que condenou a invasão da Ucrânia?', 'A resolução teve 141 votos a favor, 5 contra e 35 abstenções.');
INSERT INTO alternativas (id_pergunta, texto, correta) VALUES (6, '41', 0);
INSERT INTO alternativas (id_pergunta, texto, correta) VALUES (6, '93', 0);
INSERT INTO alternativas (id_pergunta, texto, correta) VALUES (6, '141', 1);
INSERT INTO alternativas (id_pergunta, texto, correta) VALUES (6, '193', 0);
INSERT INTO perguntas (id, id_quiz, id_guerra, enunciado, explicacao) VALUES (7, 1, NULL, 'Na primeira etapa para resolver um conflito, o que devemos fazer?', 'Entender o que aconteceu e o que cada pessoa precisa evita que interpretações sejam tratadas como fatos. Veja o guia completo na aba Soluções.');
INSERT INTO alternativas (id_pergunta, texto, correta) VALUES (7, 'Escolher um culpado', 0);
INSERT INTO alternativas (id_pergunta, texto, correta) VALUES (7, 'Separar fatos, interpretações e necessidades', 1);
INSERT INTO alternativas (id_pergunta, texto, correta) VALUES (7, 'Votar rapidamente', 0);
INSERT INTO alternativas (id_pergunta, texto, correta) VALUES (7, 'Evitar o assunto', 0);
INSERT INTO perguntas (id, id_quiz, id_guerra, enunciado, explicacao) VALUES (8, 1, NULL, 'Ao presenciar uma agressão persistente contra um colega, qual é a prioridade?', 'Em situações de violência, a segurança vem primeiro. Acionar a equipe da escola ou um adulto responsável protege a vítima e você.');
INSERT INTO alternativas (id_pergunta, texto, correta) VALUES (8, 'Confrontar sozinho quem agride', 0);
INSERT INTO alternativas (id_pergunta, texto, correta) VALUES (8, 'Gravar e publicar nas redes', 0);
INSERT INTO alternativas (id_pergunta, texto, correta) VALUES (8, 'Garantir a segurança e procurar um adulto responsável', 1);
INSERT INTO alternativas (id_pergunta, texto, correta) VALUES (8, 'Esperar que passe', 0);
