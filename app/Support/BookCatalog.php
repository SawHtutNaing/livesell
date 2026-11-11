<?php

namespace App\Support;

/**
 * Starting catalogue for a new book shop: well-known English books and Japanese
 * learning books. [title, author, publisher, language, level, year, category, price Ks, stock, shelf]
 */
class BookCatalog
{
    public const CATEGORIES = [
        'English Fiction',
        'English Non-fiction',
        'English Language Learning',
        'Japanese Language (JLPT)',
        'Japanese Kanji & Vocabulary',
        'Children',
    ];

    public const BOOKS = [
        // English fiction
        ['To Kill a Mockingbird', 'Harper Lee', 'Harper Perennial', 'English', null, 1960, 'English Fiction', 28000, 6, 'A1'],
        ['Nineteen Eighty-Four', 'George Orwell', 'Penguin Books', 'English', null, 1949, 'English Fiction', 24000, 8, 'A1'],
        ['Animal Farm', 'George Orwell', 'Penguin Books', 'English', null, 1945, 'English Fiction', 15000, 10, 'A1'],
        ['Pride and Prejudice', 'Jane Austen', 'Penguin Classics', 'English', null, 1813, 'English Fiction', 18000, 5, 'A1'],
        ['The Great Gatsby', 'F. Scott Fitzgerald', 'Scribner', 'English', null, 1925, 'English Fiction', 20000, 7, 'A1'],
        ['The Catcher in the Rye', 'J. D. Salinger', 'Little, Brown', 'English', null, 1951, 'English Fiction', 22000, 4, 'A2'],
        ['The Alchemist', 'Paulo Coelho', 'HarperOne', 'English', null, 1988, 'English Fiction', 25000, 12, 'A2'],
        ['Harry Potter and the Philosopher\'s Stone', 'J. K. Rowling', 'Bloomsbury', 'English', null, 1997, 'English Fiction', 32000, 9, 'A2'],
        ['The Little Prince', 'Antoine de Saint-Exupéry', 'Harcourt', 'English', null, 1943, 'English Fiction', 14000, 15, 'A2'],
        ['Norwegian Wood', 'Haruki Murakami', 'Vintage', 'English', null, 1987, 'English Fiction', 30000, 5, 'A2'],

        // English non-fiction
        ['Atomic Habits', 'James Clear', 'Avery', 'English', null, 2018, 'English Non-fiction', 38000, 14, 'B1'],
        ['Sapiens: A Brief History of Humankind', 'Yuval Noah Harari', 'Harper', 'English', null, 2011, 'English Non-fiction', 42000, 6, 'B1'],
        ['The Psychology of Money', 'Morgan Housel', 'Harriman House', 'English', null, 2020, 'English Non-fiction', 32000, 11, 'B1'],
        ['Rich Dad Poor Dad', 'Robert T. Kiyosaki', 'Plata Publishing', 'English', null, 1997, 'English Non-fiction', 26000, 13, 'B1'],
        ['Thinking, Fast and Slow', 'Daniel Kahneman', 'Farrar, Straus and Giroux', 'English', null, 2011, 'English Non-fiction', 40000, 4, 'B2'],
        ['The 7 Habits of Highly Effective People', 'Stephen R. Covey', 'Simon & Schuster', 'English', null, 1989, 'English Non-fiction', 30000, 7, 'B2'],
        ['Deep Work', 'Cal Newport', 'Grand Central', 'English', null, 2016, 'English Non-fiction', 30000, 5, 'B2'],
        ['Man\'s Search for Meaning', 'Viktor E. Frankl', 'Beacon Press', 'English', null, 1946, 'English Non-fiction', 20000, 8, 'B2'],
        ['Ikigai: The Japanese Secret to a Long and Happy Life', 'Héctor García & Francesc Miralles', 'Penguin Books', 'English', null, 2016, 'English Non-fiction', 24000, 10, 'B2'],
        ['Educated', 'Tara Westover', 'Random House', 'English', null, 2018, 'English Non-fiction', 34000, 3, 'B2'],

        // English language learning
        ['English Grammar in Use (Intermediate)', 'Raymond Murphy', 'Cambridge University Press', 'English', 'B1', 2019, 'English Language Learning', 45000, 12, 'C1'],
        ['Essential Grammar in Use (Elementary)', 'Raymond Murphy', 'Cambridge University Press', 'English', 'A1', 2015, 'English Language Learning', 40000, 10, 'C1'],
        ['Advanced Grammar in Use', 'Martin Hewings', 'Cambridge University Press', 'English', 'C1', 2013, 'English Language Learning', 48000, 4, 'C1'],
        ['English Vocabulary in Use (Upper-intermediate)', 'Michael McCarthy & Felicity O\'Dell', 'Cambridge University Press', 'English', 'B2', 2017, 'English Language Learning', 46000, 6, 'C1'],
        ['Cambridge IELTS 18 Academic', 'Cambridge Assessment English', 'Cambridge University Press', 'English', 'B2', 2023, 'English Language Learning', 52000, 9, 'C2'],
        ['Word Power Made Easy', 'Norman Lewis', 'Anchor', 'English', 'B2', 1978, 'English Language Learning', 22000, 8, 'C2'],
        ['Oxford Word Skills (Intermediate)', 'Ruth Gairns & Stuart Redman', 'Oxford University Press', 'English', 'B1', 2020, 'English Language Learning', 42000, 5, 'C2'],

        // Japanese language (JLPT)
        ['Minna no Nihongo Shokyu I — Main Textbook', '3A Corporation', '3A Corporation', 'Japanese', 'N5', 2012, 'Japanese Language (JLPT)', 38000, 15, 'D1'],
        ['Minna no Nihongo Shokyu I — Translation & Grammar Notes (English)', '3A Corporation', '3A Corporation', 'Japanese', 'N5', 2012, 'Japanese Language (JLPT)', 30000, 12, 'D1'],
        ['Minna no Nihongo Shokyu II — Main Textbook', '3A Corporation', '3A Corporation', 'Japanese', 'N4', 2013, 'Japanese Language (JLPT)', 38000, 10, 'D1'],
        ['GENKI I: An Integrated Course in Elementary Japanese', 'Eri Banno et al.', 'The Japan Times', 'Japanese', 'N5', 2020, 'Japanese Language (JLPT)', 55000, 8, 'D2'],
        ['GENKI II: An Integrated Course in Elementary Japanese', 'Eri Banno et al.', 'The Japan Times', 'Japanese', 'N4', 2020, 'Japanese Language (JLPT)', 55000, 6, 'D2'],
        ['Japanese for Busy People I', 'AJALT', 'Kodansha', 'Japanese', 'N5', 2012, 'Japanese Language (JLPT)', 42000, 4, 'D2'],
        ['Marugoto: Japanese Language and Culture — Elementary 1 (A2)', 'The Japan Foundation', 'Sanshusha', 'Japanese', 'N4', 2014, 'Japanese Language (JLPT)', 36000, 5, 'D2'],
        ['Quartet I: Intermediate Japanese', 'Yoko Sakai et al.', 'The Japan Times', 'Japanese', 'N3', 2014, 'Japanese Language (JLPT)', 58000, 4, 'D3'],
        ['TOBIRA: Gateway to Advanced Japanese', 'Mayumi Oka et al.', 'Kurosio Publishers', 'Japanese', 'N2', 2009, 'Japanese Language (JLPT)', 60000, 3, 'D3'],
        ['Try! JLPT N4 Grammar', 'ABK', 'Ask Publishing', 'Japanese', 'N4', 2014, 'Japanese Language (JLPT)', 28000, 9, 'D3'],
        ['Try! JLPT N3 Grammar', 'ABK', 'Ask Publishing', 'Japanese', 'N3', 2014, 'Japanese Language (JLPT)', 28000, 8, 'D3'],
        ['Nihongo So-matome N3 Grammar', 'Hitoko Sasaki & Noriko Matsumoto', 'Ask Publishing', 'Japanese', 'N3', 2010, 'Japanese Language (JLPT)', 26000, 11, 'D4'],
        ['Nihongo So-matome N2 Grammar', 'Hitoko Sasaki & Noriko Matsumoto', 'Ask Publishing', 'Japanese', 'N2', 2010, 'Japanese Language (JLPT)', 26000, 7, 'D4'],
        ['Shin Kanzen Master N2 Grammar', 'Etsuko Tomomatsu et al.', '3A Corporation', 'Japanese', 'N2', 2011, 'Japanese Language (JLPT)', 34000, 6, 'D4'],
        ['Shin Kanzen Master N1 Reading', 'Rie Fukui et al.', '3A Corporation', 'Japanese', 'N1', 2011, 'Japanese Language (JLPT)', 34000, 3, 'D4'],
        ['JLPT Official Practice Workbook N3', 'Japan Educational Exchanges and Services', 'Bonjinsha', 'Japanese', 'N3', 2018, 'Japanese Language (JLPT)', 30000, 5, 'D5'],
        ['JLPT Official Practice Workbook N2', 'Japan Educational Exchanges and Services', 'Bonjinsha', 'Japanese', 'N2', 2018, 'Japanese Language (JLPT)', 30000, 4, 'D5'],

        // Japanese kanji & vocabulary
        ['Kanji Look and Learn', 'Eri Banno et al.', 'The Japan Times', 'Japanese', 'N4', 2009, 'Japanese Kanji & Vocabulary', 45000, 7, 'E1'],
        ['Basic Kanji Book Vol. 1', 'Chieko Kano et al.', 'Bonjinsha', 'Japanese', 'N5', 1989, 'Japanese Kanji & Vocabulary', 32000, 6, 'E1'],
        ['Nihongo So-matome N3 Kanji', 'Hitoko Sasaki & Noriko Matsumoto', 'Ask Publishing', 'Japanese', 'N3', 2010, 'Japanese Kanji & Vocabulary', 26000, 8, 'E1'],
        ['Nihongo So-matome N2 Vocabulary', 'Hitoko Sasaki & Noriko Matsumoto', 'Ask Publishing', 'Japanese', 'N2', 2010, 'Japanese Kanji & Vocabulary', 26000, 5, 'E2'],
        ['Speed Master N3 Vocabulary', 'Kurosio Publishers', 'J Research', 'Japanese', 'N3', 2012, 'Japanese Kanji & Vocabulary', 30000, 2, 'E2'],

        // Children
        ['The Very Hungry Caterpillar', 'Eric Carle', 'Philomel Books', 'English', null, 1969, 'Children', 16000, 9, 'F1'],
        ['Charlotte\'s Web', 'E. B. White', 'HarperCollins', 'English', null, 1952, 'Children', 18000, 6, 'F1'],
        ['Matilda', 'Roald Dahl', 'Puffin Books', 'English', null, 1988, 'Children', 20000, 5, 'F1'],
    ];
}
