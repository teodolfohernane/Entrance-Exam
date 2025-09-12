<?php
session_start();
require_once '../../config/database.php';

// Check if user is admin
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: ../../index.php');
    exit();
}

// Handle AJAX request for getting exam data
if (isset($_GET['action']) && $_GET['action'] === 'get_exam' && isset($_GET['id'])) {
    header('Content-Type: application/json');
    try {
        $stmt = $pdo->prepare("SELECT * FROM exams WHERE id = ?");
        $stmt->execute([$_GET['id']]);
        $exam = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($exam) {
            echo json_encode(['success' => true, 'exam' => $exam]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Exam not found']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
    exit();
}

// Function to randomize answer positions
function randomizeAnswers($question_data) {
    $options = $question_data['options'];
    $correct_index = $question_data['correct'];
    
    // Get the correct answer
    $correct_answer = $options[$correct_index];
    
    // Shuffle the options array
    shuffle($options);
    
    // Find the new position of the correct answer
    $new_correct_index = array_search($correct_answer, $options);
    
    return [
        'question' => $question_data['question'],
        'options' => $options,
        'correct' => $new_correct_index
    ];
}

// Function to generate category-specific questions
function generateCategoryQuestions($category_name) {
    $category_lower = strtolower(trim($category_name));
    
    // Check for Mathematics
    if (strpos($category_lower, 'mathematics') !== false || strpos($category_lower, 'math') !== false) {
        return [
            [
                'question' => 'What is the value of 2 + 2?',
                'options' => ['3', '4', '5', '6'],
                'correct' => 1
            ],
            [
                'question' => 'What is the square root of 16?',
                'options' => ['2', '4', '8', '16'],
                'correct' => 1
            ],
            [
                'question' => 'What is 5 × 7?',
                'options' => ['30', '35', '40', '45'],
                'correct' => 1
            ],
            [
                'question' => 'What is the area of a rectangle with length 5 and width 3?',
                'options' => ['8', '15', '16', '20'],
                'correct' => 1
            ],
            [
                'question' => 'What is 100 ÷ 4?',
                'options' => ['20', '25', '30', '35'],
                'correct' => 1
            ]
        ];
    // Check for Biology
    } elseif (strpos($category_lower, 'biology') !== false || strpos($category_lower, 'bio') !== false) {
        return [
            [
                'question' => 'What is the process by which plants make their own food?',
                'options' => ['Respiration', 'Photosynthesis', 'Digestion', 'Circulation'],
                'correct' => 1
            ],
            [
                'question' => 'What is the basic unit of life?',
                'options' => ['Atom', 'Molecule', 'Cell', 'Tissue'],
                'correct' => 2
            ],
            [
                'question' => 'What is the powerhouse of the cell?',
                'options' => ['Nucleus', 'Mitochondria', 'Ribosome', 'Chloroplast'],
                'correct' => 1
            ],
            [
                'question' => 'What type of blood cells fight infections?',
                'options' => ['Red blood cells', 'White blood cells', 'Platelets', 'Plasma'],
                'correct' => 1
            ],
            [
                'question' => 'What is the study of heredity called?',
                'options' => ['Ecology', 'Genetics', 'Anatomy', 'Physiology'],
                'correct' => 1
            ]
        ];
    // Check for Chemistry
    } elseif (strpos($category_lower, 'chemistry') !== false) {
        return [
            [
                'question' => 'What is the chemical symbol for water?',
                'options' => ['H2O', 'CO2', 'NaCl', 'O2'],
                'correct' => 0
            ],
            [
                'question' => 'What is the atomic number of carbon?',
                'options' => ['6', '12', '14', '16'],
                'correct' => 0
            ],
            [
                'question' => 'What is the pH of pure water?',
                'options' => ['5', '6', '7', '8'],
                'correct' => 2
            ],
            [
                'question' => 'What is the chemical symbol for gold?',
                'options' => ['Au', 'Ag', 'Al', 'Fe'],
                'correct' => 0
            ],
            [
                'question' => 'What type of bond forms between metals and non-metals?',
                'options' => ['Covalent', 'Ionic', 'Metallic', 'Hydrogen'],
                'correct' => 1
            ]
        ];
    // Check for Literature
    } elseif (strpos($category_lower, 'literature') !== false) {
        return [
            [
                'question' => 'Who wrote the novel "Noli Me Tangere"?',
                'options' => ['Jose Rizal', 'Andres Bonifacio', 'Emilio Aguinaldo', 'Juan Luna'],
                'correct' => 0
            ],
            [
                'question' => 'What is a sonnet?',
                'options' => ['A 14-line poem', 'A short story', 'A novel', 'A play'],
                'correct' => 0
            ],
            [
                'question' => 'What literary device compares two things using "like" or "as"?',
                'options' => ['Metaphor', 'Simile', 'Personification', 'Alliteration'],
                'correct' => 1
            ],
            [
                'question' => 'Who wrote "Romeo and Juliet"?',
                'options' => ['Charles Dickens', 'William Shakespeare', 'Mark Twain', 'Jane Austen'],
                'correct' => 1
            ],
            [
                'question' => 'What is the main character in a story called?',
                'options' => ['Antagonist', 'Protagonist', 'Narrator', 'Author'],
                'correct' => 1
            ]
        ];
    // Check for Communication
    } elseif (strpos($category_lower, 'communication') !== false) {
        return [
            [
                'question' => 'What is the most important element of effective communication?',
                'options' => ['Speaking loudly', 'Listening actively', 'Using big words', 'Talking fast'],
                'correct' => 1
            ],
            [
                'question' => 'What is nonverbal communication?',
                'options' => ['Written messages', 'Body language and gestures', 'Phone calls', 'Text messages'],
                'correct' => 1
            ],
            [
                'question' => 'What is the purpose of feedback in communication?',
                'options' => ['To criticize', 'To confirm understanding', 'To interrupt', 'To show dominance'],
                'correct' => 1
            ],
            [
                'question' => 'What is a communication barrier?',
                'options' => ['A wall', 'Something that prevents effective communication', 'A phone', 'A computer'],
                'correct' => 1
            ],
            [
                'question' => 'What is the first step in the communication process?',
                'options' => ['Speaking', 'Listening', 'Encoding the message', 'Decoding the message'],
                'correct' => 2
            ]
        ];
    // Check for Economics
    } elseif (strpos($category_lower, 'economics') !== false) {
        return [
            [
                'question' => 'What is the study of how societies use scarce resources?',
                'options' => ['Biology', 'Economics', 'History', 'Geography'],
                'correct' => 1
            ],
            [
                'question' => 'What is supply and demand?',
                'options' => ['A store', 'The relationship between price and quantity', 'A bank', 'A government policy'],
                'correct' => 1
            ],
            [
                'question' => 'What is inflation?',
                'options' => ['Economic growth', 'Rising prices over time', 'Unemployment', 'Tax increase'],
                'correct' => 1
            ],
            [
                'question' => 'What is GDP?',
                'options' => ['Government Department', 'Gross Domestic Product', 'General Data Processing', 'Global Development Program'],
                'correct' => 1
            ],
            [
                'question' => 'What is opportunity cost?',
                'options' => ['The cost of opportunity', 'The value of the next best alternative', 'Free opportunity', 'Expensive opportunity'],
                'correct' => 1
            ]
        ];
    // Check for Fundamentals of Accounting
    } elseif (strpos($category_lower, 'fundamentals of accounting') !== false || strpos($category_lower, 'accounting') !== false) {
        return [
            [
                'question' => 'What is the basic accounting equation?',
                'options' => ['Assets = Liabilities + Equity', 'Revenue = Expenses + Profit', 'Assets = Revenue + Expenses', 'Liabilities = Assets - Revenue'],
                'correct' => 0
            ],
            [
                'question' => 'What is a debit in accounting?',
                'options' => ['An increase in assets', 'A decrease in assets', 'An increase in liabilities', 'A decrease in equity'],
                'correct' => 0
            ],
            [
                'question' => 'What is the purpose of a balance sheet?',
                'options' => ['To show profit', 'To show financial position at a point in time', 'To show cash flow', 'To show revenue'],
                'correct' => 1
            ],
            [
                'question' => 'What is double-entry bookkeeping?',
                'options' => ['Recording transactions twice', 'Every transaction affects at least two accounts', 'Using two books', 'Recording in two currencies'],
                'correct' => 1
            ],
            [
                'question' => 'What is an asset?',
                'options' => ['Something you owe', 'Something you own', 'Something you earn', 'Something you spend'],
                'correct' => 1
            ]
        ];
    // Check for Management
    } elseif (strpos($category_lower, 'management') !== false) {
        return [
            [
                'question' => 'What are the four functions of management?',
                'options' => ['Planning, Organizing, Leading, Controlling', 'Hiring, Firing, Training, Paying', 'Buying, Selling, Marketing, Accounting', 'Reading, Writing, Speaking, Listening'],
                'correct' => 0
            ],
            [
                'question' => 'What is leadership?',
                'options' => ['Having authority', 'Influencing others to achieve goals', 'Being the boss', 'Making decisions'],
                'correct' => 1
            ],
            [
                'question' => 'What is delegation?',
                'options' => ['Firing employees', 'Assigning tasks to others', 'Hiring new staff', 'Setting goals'],
                'correct' => 1
            ],
            [
                'question' => 'What is organizational culture?',
                'options' => ['The building design', 'The shared values and beliefs of an organization', 'The profit margin', 'The number of employees'],
                'correct' => 1
            ],
            [
                'question' => 'What is strategic planning?',
                'options' => ['Daily operations', 'Long-term goal setting and planning', 'Employee scheduling', 'Budget preparation'],
                'correct' => 1
            ]
        ];
    // Check for Philosophy
    } elseif (strpos($category_lower, 'philosophy') !== false) {
        return [
            [
                'question' => 'What is philosophy?',
                'options' => ['The study of plants', 'The study of fundamental questions about existence', 'The study of history', 'The study of mathematics'],
                'correct' => 1
            ],
            [
                'question' => 'Who said "I think, therefore I am"?',
                'options' => ['Plato', 'Aristotle', 'Descartes', 'Socrates'],
                'correct' => 2
            ],
            [
                'question' => 'What is ethics?',
                'options' => ['The study of right and wrong', 'The study of beauty', 'The study of knowledge', 'The study of reality'],
                'correct' => 0
            ],
            [
                'question' => 'What is metaphysics?',
                'options' => ['The study of physics', 'The study of the nature of reality', 'The study of medicine', 'The study of chemistry'],
                'correct' => 1
            ],
            [
                'question' => 'What is epistemology?',
                'options' => ['The study of knowledge', 'The study of beauty', 'The study of ethics', 'The study of politics'],
                'correct' => 0
            ]
        ];
    } else {
        // Default questions for any category
        return [
            [
                'question' => 'What is the capital of the Philippines?',
                'options' => ['Manila', 'Cebu', 'Davao', 'Quezon City'],
                'correct' => 0
            ],
            [
                'question' => 'Which country is known as the Land of the Rising Sun?',
                'options' => ['China', 'Japan', 'Korea', 'Thailand'],
                'correct' => 1
            ],
            [
                'question' => 'What year did World War II end?',
                'options' => ['1943', '1944', '1945', '1946'],
                'correct' => 2
            ],
            [
                'question' => 'Who painted the Mona Lisa?',
                'options' => ['Van Gogh', 'Picasso', 'Da Vinci', 'Michelangelo'],
                'correct' => 2
            ],
            [
                'question' => 'What is the largest planet in our solar system?',
                'options' => ['Earth', 'Jupiter', 'Saturn', 'Neptune'],
                'correct' => 1
            ]
        ];
    }
}

// Function to generate additional category-specific questions
function generateAdditionalCategoryQuestions($category_name, $count) {
    $category_lower = strtolower($category_name);
    $questions = [];
    
    // Check for Mathematics
    if (strpos($category_lower, 'mathematics') !== false || strpos($category_lower, 'math') !== false) {
        $math_questions = [
            ['What is 12 × 3?', ['30', '36', '42', '48'], 1],
            ['What is the perimeter of a square with side 4?', ['12', '16', '20', '24'], 1],
            ['What is 144 ÷ 12?', ['10', '11', '12', '13'], 2],
            ['What is 7²?', ['42', '49', '56', '63'], 1],
            ['What is the value of π (pi)?', ['3.14', '3.15', '3.16', '3.17'], 0],
            ['What is 8 × 9?', ['64', '72', '80', '88'], 1],
            ['What is the area of a circle with radius 3?', ['9π', '6π', '12π', '18π'], 0],
            ['What is 15% of 200?', ['25', '30', '35', '40'], 1],
            ['What is the slope of y = 2x + 3?', ['2', '3', '5', '6'], 0],
            ['What is log₁₀(100)?', ['1', '2', '10', '100'], 1]
        ];
        $questions = array_slice($math_questions, 0, $count);
    // Check for Biology
    } elseif (strpos($category_lower, 'biology') !== false || strpos($category_lower, 'bio') !== false) {
        $bio_questions = [
            ['What is the chemical symbol for gold?', ['Au', 'Ag', 'Al', 'Fe'], 0],
            ['What is the largest mammal in the world?', ['Elephant', 'Blue whale', 'Giraffe', 'Hippopotamus'], 1],
            ['Which planet is closest to the Sun?', ['Venus', 'Mercury', 'Earth', 'Mars'], 1],
            ['What is the hardest natural substance?', ['Gold', 'Iron', 'Diamond', 'Quartz'], 2],
            ['What gas do plants absorb from the atmosphere?', ['Oxygen', 'Carbon dioxide', 'Nitrogen', 'Hydrogen'], 1],
            ['What is the study of insects called?', ['Entomology', 'Ornithology', 'Herpetology', 'Ichthyology'], 0],
            ['What is the largest organ in the human body?', ['Liver', 'Skin', 'Lung', 'Heart'], 1],
            ['What type of blood cells carry oxygen?', ['White blood cells', 'Red blood cells', 'Platelets', 'Plasma'], 1],
            ['What is the process of cell division called?', ['Photosynthesis', 'Mitosis', 'Respiration', 'Digestion'], 1],
            ['What is the smallest unit of life?', ['Atom', 'Molecule', 'Cell', 'Tissue'], 2]
        ];
        $questions = array_slice($bio_questions, 0, $count);
    // Check for Chemistry
    } elseif (strpos($category_lower, 'chemistry') !== false) {
        $chem_questions = [
            ['What is the chemical symbol for gold?', ['Au', 'Ag', 'Al', 'Fe'], 0],
            ['What is the atomic number of carbon?', ['6', '12', '14', '16'], 0],
            ['What is the pH of pure water?', ['5', '6', '7', '8'], 2],
            ['What is the chemical symbol for gold?', ['Au', 'Ag', 'Al', 'Fe'], 0],
            ['What type of bond forms between metals and non-metals?', ['Covalent', 'Ionic', 'Metallic', 'Hydrogen'], 1],
            ['What is the chemical formula for table salt?', ['NaCl', 'KCl', 'CaCl₂', 'MgCl₂'], 0],
            ['What is the most abundant gas in Earth\'s atmosphere?', ['Oxygen', 'Nitrogen', 'Carbon dioxide', 'Argon'], 1],
            ['What is the process of rusting called?', ['Oxidation', 'Reduction', 'Combustion', 'Decomposition'], 0],
            ['What is the chemical symbol for iron?', ['Fe', 'Ir', 'In', 'I'], 0],
            ['What is the pH of lemon juice?', ['2-3', '4-5', '6-7', '8-9'], 0]
        ];
        $questions = array_slice($chem_questions, 0, $count);
    // Check for Literature
    } elseif (strpos($category_lower, 'literature') !== false) {
        $lit_questions = [
            ['Who wrote the novel "Noli Me Tangere"?', ['Jose Rizal', 'Andres Bonifacio', 'Emilio Aguinaldo', 'Juan Luna'], 0],
            ['What is a sonnet?', ['A 14-line poem', 'A short story', 'A novel', 'A play'], 0],
            ['What literary device compares two things using "like" or "as"?', ['Metaphor', 'Simile', 'Personification', 'Alliteration'], 1],
            ['Who wrote "Romeo and Juliet"?', ['Charles Dickens', 'William Shakespeare', 'Mark Twain', 'Jane Austen'], 1],
            ['What is the main character in a story called?', ['Antagonist', 'Protagonist', 'Narrator', 'Author'], 1],
            ['What is the repetition of consonant sounds called?', ['Alliteration', 'Assonance', 'Onomatopoeia', 'Metaphor'], 0],
            ['Who wrote "The Great Gatsby"?', ['Ernest Hemingway', 'F. Scott Fitzgerald', 'Mark Twain', 'John Steinbeck'], 1],
            ['What is a haiku?', ['A 3-line poem', 'A 5-line poem', 'A 7-line poem', 'A 9-line poem'], 0],
            ['What is the turning point in a story called?', ['Climax', 'Rising action', 'Falling action', 'Resolution'], 0],
            ['Who wrote "To Kill a Mockingbird"?', ['Harper Lee', 'Mark Twain', 'Ernest Hemingway', 'F. Scott Fitzgerald'], 0]
        ];
        $questions = array_slice($lit_questions, 0, $count);
    // Check for Communication
    } elseif (strpos($category_lower, 'communication') !== false) {
        $comm_questions = [
            ['What is the most important element of effective communication?', ['Speaking loudly', 'Listening actively', 'Using big words', 'Talking fast'], 1],
            ['What is nonverbal communication?', ['Written messages', 'Body language and gestures', 'Phone calls', 'Text messages'], 1],
            ['What is the purpose of feedback in communication?', ['To criticize', 'To confirm understanding', 'To interrupt', 'To show dominance'], 1],
            ['What is a communication barrier?', ['A wall', 'Something that prevents effective communication', 'A phone', 'A computer'], 1],
            ['What is the first step in the communication process?', ['Speaking', 'Listening', 'Encoding the message', 'Decoding the message'], 2],
            ['What is active listening?', ['Listening while doing other things', 'Fully concentrating on the speaker', 'Interrupting to ask questions', 'Taking notes while listening'], 1],
            ['What is the 7-38-55 rule in communication?', ['Words, tone, body language percentages', 'Time management rule', 'Meeting duration rule', 'Email response rule'], 0],
            ['What is empathy in communication?', ['Agreeing with everything', 'Understanding others\' feelings', 'Being polite', 'Speaking clearly'], 1],
            ['What is the purpose of paraphrasing?', ['To repeat exactly', 'To show understanding', 'To change the topic', 'To end the conversation'], 1],
            ['What is cross-cultural communication?', ['Speaking multiple languages', 'Communicating across different cultures', 'Using technology', 'Public speaking'], 1]
        ];
        $questions = array_slice($comm_questions, 0, $count);
    // Check for Economics
    } elseif (strpos($category_lower, 'economics') !== false) {
        $econ_questions = [
            ['What is the study of how societies use scarce resources?', ['Biology', 'Economics', 'History', 'Geography'], 1],
            ['What is supply and demand?', ['A store', 'The relationship between price and quantity', 'A bank', 'A government policy'], 1],
            ['What is inflation?', ['Economic growth', 'Rising prices over time', 'Unemployment', 'Tax increase'], 1],
            ['What is GDP?', ['Government Department', 'Gross Domestic Product', 'General Data Processing', 'Global Development Program'], 1],
            ['What is opportunity cost?', ['The cost of opportunity', 'The value of the next best alternative', 'Free opportunity', 'Expensive opportunity'], 1],
            ['What is a market economy?', ['Government-controlled economy', 'Economy based on supply and demand', 'Barter economy', 'Socialist economy'], 1],
            ['What is fiscal policy?', ['Banking policy', 'Government spending and taxation', 'Trade policy', 'Monetary policy'], 1],
            ['What is a monopoly?', ['Multiple sellers', 'Single seller in a market', 'Government control', 'Free competition'], 1],
            ['What is the law of diminishing returns?', ['Increasing returns', 'Decreasing marginal productivity', 'Constant returns', 'No returns'], 1],
            ['What is comparative advantage?', ['Absolute advantage', 'Producing at lower opportunity cost', 'Higher efficiency', 'Lower cost'], 1]
        ];
        $questions = array_slice($econ_questions, 0, $count);
    // Check for Fundamentals of Accounting
    } elseif (strpos($category_lower, 'fundamentals of accounting') !== false || strpos($category_lower, 'accounting') !== false) {
        $accounting_questions = [
            ['What is the basic accounting equation?', ['Assets = Liabilities + Equity', 'Revenue = Expenses + Profit', 'Assets = Revenue + Expenses', 'Liabilities = Assets - Revenue'], 0],
            ['What is a debit in accounting?', ['An increase in assets', 'A decrease in assets', 'An increase in liabilities', 'A decrease in equity'], 0],
            ['What is the purpose of a balance sheet?', ['To show profit', 'To show financial position at a point in time', 'To show cash flow', 'To show revenue'], 1],
            ['What is double-entry bookkeeping?', ['Recording transactions twice', 'Every transaction affects at least two accounts', 'Using two books', 'Recording in two currencies'], 1],
            ['What is an asset?', ['Something you owe', 'Something you own', 'Something you earn', 'Something you spend'], 1],
            ['What is a liability?', ['Something you own', 'Something you owe', 'Something you earn', 'Something you spend'], 1],
            ['What is owner\'s equity?', ['Total assets', 'Assets minus liabilities', 'Total revenue', 'Total expenses'], 1],
            ['What is revenue?', ['Money spent', 'Money earned from business operations', 'Money borrowed', 'Money saved'], 1],
            ['What is an expense?', ['Money earned', 'Money spent to generate revenue', 'Money borrowed', 'Money invested'], 1],
            ['What is the accounting cycle?', ['Monthly process', 'Steps to record and report financial transactions', 'Yearly process', 'Daily process'], 1]
        ];
        $questions = array_slice($accounting_questions, 0, $count);
    // Check for Management
    } elseif (strpos($category_lower, 'management') !== false) {
        $mgmt_questions = [
            ['What are the four functions of management?', ['Planning, Organizing, Leading, Controlling', 'Hiring, Firing, Training, Paying', 'Buying, Selling, Marketing, Accounting', 'Reading, Writing, Speaking, Listening'], 0],
            ['What is leadership?', ['Having authority', 'Influencing others to achieve goals', 'Being the boss', 'Making decisions'], 1],
            ['What is delegation?', ['Firing employees', 'Assigning tasks to others', 'Hiring new staff', 'Setting goals'], 1],
            ['What is organizational culture?', ['The building design', 'The shared values and beliefs of an organization', 'The profit margin', 'The number of employees'], 1],
            ['What is strategic planning?', ['Daily operations', 'Long-term goal setting and planning', 'Employee scheduling', 'Budget preparation'], 1],
            ['What is motivation in management?', ['Forcing employees', 'Inspiring employees to perform', 'Paying high salaries', 'Providing benefits'], 1],
            ['What is organizational structure?', ['Building layout', 'How tasks are divided and coordinated', 'Employee hierarchy', 'Company policies'], 1],
            ['What is change management?', ['Firing employees', 'Managing organizational changes', 'Changing policies', 'Moving offices'], 1],
            ['What is team building?', ['Building physical teams', 'Creating effective work groups', 'Hiring teams', 'Training individuals'], 1],
            ['What is performance management?', ['Managing salaries', 'Monitoring and improving employee performance', 'Managing schedules', 'Managing budgets'], 1]
        ];
        $questions = array_slice($mgmt_questions, 0, $count);
    // Check for Philosophy
    } elseif (strpos($category_lower, 'philosophy') !== false) {
        $phil_questions = [
            ['What is philosophy?', ['The study of plants', 'The study of fundamental questions about existence', 'The study of history', 'The study of mathematics'], 1],
            ['Who said "I think, therefore I am"?', ['Plato', 'Aristotle', 'Descartes', 'Socrates'], 2],
            ['What is ethics?', ['The study of right and wrong', 'The study of beauty', 'The study of knowledge', 'The study of reality'], 0],
            ['What is metaphysics?', ['The study of physics', 'The study of the nature of reality', 'The study of medicine', 'The study of chemistry'], 1],
            ['What is epistemology?', ['The study of knowledge', 'The study of beauty', 'The study of ethics', 'The study of politics'], 0],
            ['Who was the teacher of Plato?', ['Aristotle', 'Socrates', 'Descartes', 'Kant'], 1],
            ['What is the Socratic method?', ['Teaching by telling', 'Teaching through questioning', 'Teaching by example', 'Teaching by testing'], 1],
            ['What is existentialism?', ['The study of existence', 'A philosophical movement emphasizing individual existence', 'The study of logic', 'The study of ethics'], 1],
            ['What is utilitarianism?', ['The greatest good for the greatest number', 'Individual rights', 'Divine command', 'Natural law'], 0],
            ['What is the categorical imperative?', ['A moral rule', 'Kant\'s moral principle', 'A legal rule', 'A religious rule'], 1]
        ];
        $questions = array_slice($phil_questions, 0, $count);
    } else {
        // Default questions for any category
        $general_questions = [
            ['What is teamwork?', ['Working alone', 'Collaborating with others', 'Competing', 'Avoiding others'], 1],
            ['What is critical thinking?', ['Memorizing facts', 'Analyzing and evaluating information', 'Following instructions', 'Guessing answers'], 1],
            ['What is the importance of reading?', ['To pass time', 'To gain knowledge and improve vocabulary', 'To avoid talking', 'To look busy'], 1],
            ['What is time management?', ['Working all day', 'Organizing and planning time effectively', 'Working fast', 'Avoiding work'], 1],
            ['What is problem-solving?', ['Avoiding problems', 'Finding solutions to challenges', 'Creating problems', 'Ignoring issues'], 1]
        ];
        $questions = array_slice($general_questions, 0, $count);
    }
    
    $result = [];
    foreach ($questions as $q) {
        $result[] = [
            'question' => $q[0],
            'options' => $q[1],
            'correct' => $q[2]
        ];
    }
    
    return $result;
}

$__itDisplayName = $_SESSION['name'] ?? 'Admin';
$__itProfileImg = '';

// Fetch user profile picture
try {
    $uid = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : (isset($_SESSION['admin_id']) ? (int)$_SESSION['admin_id'] : 0);
    if ($uid > 0) {
        $s = $pdo->prepare('SELECT name, profile_photo FROM users WHERE id = ?');
        $s->execute([$uid]);
        if ($r = $s->fetch(PDO::FETCH_ASSOC)) {
            if (!empty($r['name'])) { $__itDisplayName = (string)$r['name']; }
            $photo = (string)($r['profile_photo'] ?? '');
            if ($photo !== '') {
                $__itProfileImg = (preg_match('/^(\.\.\/|\/)/', $photo)) ? $photo : ('../../uploads/profile_photos/' . $photo);
            }
        }
    }
} catch (PDOException $e) {
    // Use default if database error
}

// Create tables if they don't exist
try {
    $create_exams_table = "
        CREATE TABLE IF NOT EXISTS exams (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            description TEXT,
            strand_id INT,
            category_id INT,
            duration_minutes INT NOT NULL DEFAULT 60,
            total_questions INT NOT NULL DEFAULT 0,
            attempts_allowed INT NOT NULL DEFAULT 1,
            passing_score INT NOT NULL DEFAULT 60,
            is_active BOOLEAN DEFAULT TRUE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX (strand_id),
            INDEX (category_id),
            INDEX (is_active)
        )
    ";
    
    $create_questions_table = "
        CREATE TABLE IF NOT EXISTS questions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            exam_id INT NOT NULL,
            category_id INT,
            question_text TEXT NOT NULL,
            question_type VARCHAR(50) DEFAULT 'multiple_choice',
            points INT DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX (exam_id),
            INDEX (category_id),
            FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE
        )
    ";
    
    $create_question_options_table = "
        CREATE TABLE IF NOT EXISTS question_options (
            id INT AUTO_INCREMENT PRIMARY KEY,
            question_id INT NOT NULL,
            option_text TEXT NOT NULL,
            is_correct BOOLEAN DEFAULT FALSE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX (question_id),
            FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
        )
    ";
    
    $create_policies_table = "
        CREATE TABLE IF NOT EXISTS exam_policies (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            content TEXT NOT NULL,
            is_active BOOLEAN DEFAULT TRUE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )
    ";
    
    $pdo->exec($create_exams_table);
    $pdo->exec($create_questions_table);
    $pdo->exec($create_question_options_table);
    $pdo->exec($create_policies_table);
} catch (PDOException $e) {
    $error = "Database error: " . $e->getMessage();
}

$success = '';
$error = '';
$active_tab = $_GET['tab'] ?? 'exam';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['create_exam'])) {
        $title = trim($_POST['title']);
        $description = trim($_POST['description']);
        $strand_id = !empty($_POST['strand_id']) ? $_POST['strand_id'] : null;
        $category_ids = isset($_POST['category_ids']) ? array_filter($_POST['category_ids']) : [];
        $duration = (int)$_POST['duration_minutes'];
        $total_questions = (int)$_POST['total_questions'];
        $attempts_allowed = (int)$_POST['attempts_allowed'];
        $passing_score = (int)$_POST['passing_score'];
        
        if (empty($title) || $duration <= 0 || $total_questions <= 0 || $attempts_allowed <= 0) {
            $error = "Title, valid duration, total questions, and attempts allowed are required.";
        } elseif (empty($category_ids)) {
            $error = "At least one category must be selected for question generation.";
        } else {
            try {
                $pdo->beginTransaction();
                
                // Create the exam (use first category as primary category_id for backward compatibility)
                $primary_category_id = !empty($category_ids) ? $category_ids[0] : null;
                $stmt = $pdo->prepare("INSERT INTO exams (title, description, strand_id, category_id, duration_minutes, total_questions, attempts_allowed, passing_score) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                if ($stmt->execute([$title, $description, $strand_id, $primary_category_id, $duration, $total_questions, $attempts_allowed, $passing_score])) {
                    $exam_id = $pdo->lastInsertId();
                    
                    // Get category-specific questions
                    $category_questions = [];
                    
                    // Fetch category names for question generation
                    $category_names = [];
                    if (!empty($category_ids)) {
                        $placeholders = str_repeat('?,', count($category_ids) - 1) . '?';
                        $cat_stmt = $pdo->prepare("SELECT id, name FROM categories WHERE id IN ($placeholders)");
                        $cat_stmt->execute($category_ids);
                        $category_names = $cat_stmt->fetchAll(PDO::FETCH_ASSOC);
                        
                    }
                    
                    // Generate ALL questions from all categories first
                    $all_questions = [];
                    $used_questions = []; // Track used questions to prevent duplicates
                    
                    foreach ($category_names as $category) {
                        $cat_id = $category['id'];
                        $cat_name = $category['name'];
                        
                        // Generate questions based on category name
                        $questions_for_category = generateCategoryQuestions($cat_name);
                        error_log("Category: $cat_name, Generated questions: " . count($questions_for_category));
                        
                        foreach ($questions_for_category as $q) {
                            // Check if this question text is already used
                            $question_text = $q['question'];
                            if (!in_array($question_text, $used_questions)) {
                                // Randomize the answer positions
                                $randomized_q = randomizeAnswers($q);
                                
                                $all_questions[] = [
                                    'category_id' => $cat_id,
                                    'question' => $randomized_q['question'],
                                    'options' => $randomized_q['options'],
                                    'correct' => $randomized_q['correct']
                                ];
                                
                                // Mark this question as used
                                $used_questions[] = $question_text;
                            }
                        }
                    }
                    
                    // Generate additional questions if needed
                    if (count($all_questions) < $total_questions) {
                        $additional_needed = $total_questions - count($all_questions);
                        $questions_per_category = ceil($additional_needed / count($category_names));
                        
                        foreach ($category_names as $category) {
                            $cat_id = $category['id'];
                            $cat_name = $category['name'];
                            
                            // Generate additional questions for this category
                            $additional_questions = generateAdditionalCategoryQuestions($cat_name, $questions_per_category);
                            
                            foreach ($additional_questions as $q) {
                                if (count($all_questions) >= $total_questions) break;
                                
                                // Check if this question text is already used
                                $question_text = $q['question'];
                                if (!in_array($question_text, $used_questions)) {
                                    $all_questions[] = [
                                        'category_id' => $cat_id,
                                        'question' => $q['question'],
                                        'options' => $q['options'],
                                        'correct' => $q['correct']
                                    ];
                                    
                                    // Mark this question as used
                                    $used_questions[] = $question_text;
                                }
                            }
                        }
                    }
                    
                    // Shuffle all questions to randomize the order
                    shuffle($all_questions);
                    
                    // Debug: Log total questions generated
                    error_log("Generated " . count($all_questions) . " unique questions for exam ID: " . $exam_id);
                    
                    // Create questions for the exam in random order
                    $questions_created = 0;
                    $questions_to_use = array_slice($all_questions, 0, $total_questions);
                    
                    foreach ($questions_to_use as $question_data) {
                        // Insert question
                        $question_stmt = $pdo->prepare("INSERT INTO questions (exam_id, category_id, question_text, question_type, points) VALUES (?, ?, ?, 'multiple_choice', 1)");
                        if ($question_stmt->execute([$exam_id, $question_data['category_id'], $question_data['question']])) {
                            $question_id = $pdo->lastInsertId();
                            
                            // Insert options for the question
                            foreach ($question_data['options'] as $index => $option_text) {
                                $is_correct = ($index == $question_data['correct']) ? 1 : 0;
                                $option_stmt = $pdo->prepare("INSERT INTO question_options (question_id, option_text, is_correct) VALUES (?, ?, ?)");
                                $option_stmt->execute([$question_id, $option_text, $is_correct]);
                            }
                            $questions_created++;
                        }
                    }
                    
                    $pdo->commit();
                    $category_count = count($category_ids);
                    $category_text = $category_count > 1 ? "across {$category_count} categories" : ($category_count == 1 ? "for 1 category" : "without categories");
                    $success = "Exam created successfully with {$total_questions} questions {$category_text}!";
                    $active_tab = 'exam-list';
                } else {
                    $pdo->rollback();
                    $error = "Failed to create exam.";
                }
            } catch (PDOException $e) {
                $pdo->rollback();
                $error = "Database error: " . $e->getMessage();
            }
        }
    }
    
    if (isset($_POST['delete_exam'])) {
        $id = $_POST['exam_id'];
        try {
            $stmt = $pdo->prepare("DELETE FROM exams WHERE id = ?");
            if ($stmt->execute([$id])) {
                $success = "Exam deleted successfully!";
                $active_tab = 'exam-list';
            } else {
                $error = "Failed to delete exam.";
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
    
    if (isset($_POST['update_exam'])) {
        $id = $_POST['exam_id'];
        $title = trim($_POST['title']);
        $strand_id = !empty($_POST['strand_id']) ? $_POST['strand_id'] : null;
        $description = trim($_POST['description']);
        $duration_minutes = (int)$_POST['duration_minutes'];
        $attempts_allowed = (int)$_POST['attempts_allowed'];
        $passing_score = (int)$_POST['passing_score'];
        
        if (empty($title) || $duration_minutes <= 0 || $attempts_allowed <= 0 || $passing_score < 0 || $passing_score > 100) {
            $error = "Please fill in all required fields with valid values.";
            $active_tab = 'exam-list';
        } else {
            try {
                $stmt = $pdo->prepare("UPDATE exams SET title = ?, strand_id = ?, description = ?, duration_minutes = ?, attempts_allowed = ?, passing_score = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
                if ($stmt->execute([$title, $strand_id, $description, $duration_minutes, $attempts_allowed, $passing_score, $id])) {
                    $success = "Exam updated successfully!";
                    $active_tab = 'exam-list';
                } else {
                    $error = "Failed to update exam.";
                }
            } catch (PDOException $e) {
                $error = "Database error: " . $e->getMessage();
            }
        }
    }
    
    if (isset($_POST['check_expired_exams'])) {
        try {
            // Use the clean API endpoint
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, 'exam_utils/auto_submit_api.php');
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/x-www-form-urlencoded'
            ]);
            curl_setopt($ch, CURLOPT_COOKIE, session_name() . '=' . session_id());
            
            $response = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            if ($http_code === 200) {
                $data = json_decode($response, true);
                if ($data['success']) {
                    $success = $data['message'];
                } else {
                    $error = $data['error'] ?? 'Unknown error occurred';
                }
            } else {
                $error = "Failed to process expired exams";
            }
            $active_tab = 'exam-list';
            
        } catch (Exception $e) {
            $error = "Error checking expired exams: " . $e->getMessage();
            $active_tab = 'exam-list';
        }
    }
    
    if (isset($_POST['toggle_exam_status'])) {
        $id = $_POST['exam_id'];
        try {
            $stmt = $pdo->prepare("UPDATE exams SET is_active = NOT is_active WHERE id = ?");
            if ($stmt->execute([$id])) {
                $success = "Exam status updated successfully!";
                $active_tab = 'exam-list';
            } else {
                $error = "Failed to update exam status.";
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
    
    if (isset($_POST['create_policy'])) {
        $title = trim($_POST['policy_title']);
        $content = trim($_POST['policy_content']);
        
        if (empty($title) || empty($content)) {
            $error = "Title and content are required for policy.";
            $active_tab = 'exam-policy';
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO exam_policies (title, content) VALUES (?, ?)");
                if ($stmt->execute([$title, $content])) {
                    $success = "Exam policy created successfully!";
                    $active_tab = 'exam-policy';
                } else {
                    $error = "Failed to create policy.";
                    $active_tab = 'exam-policy';
                }
            } catch (PDOException $e) {
                $error = "Database error: " . $e->getMessage();
                $active_tab = 'exam-policy';
            }
        }
    }
    
    if (isset($_POST['delete_policy'])) {
        $id = $_POST['policy_id'];
        try {
            $stmt = $pdo->prepare("DELETE FROM exam_policies WHERE id = ?");
            if ($stmt->execute([$id])) {
                $success = "Policy deleted successfully!";
                $active_tab = 'exam-policy';
            } else {
                $error = "Failed to delete policy.";
                $active_tab = 'exam-policy';
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
            $active_tab = 'exam-policy';
        }
    }
    
    if (isset($_POST['toggle_policy_status'])) {
        $id = $_POST['policy_id'];
        try {
            $stmt = $pdo->prepare("UPDATE exam_policies SET is_active = NOT is_active WHERE id = ?");
            if ($stmt->execute([$id])) {
                $success = "Policy status updated successfully!";
                $active_tab = 'exam-policy';
            } else {
                $error = "Failed to update policy status.";
                $active_tab = 'exam-policy';
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
            $active_tab = 'exam-policy';
        }
    }
}

// Fetch data
try {
    $strands_stmt = $pdo->query("SELECT * FROM strands WHERE is_active = TRUE ORDER BY name ASC");
    $strands = $strands_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $strands = [];
}

try {
    $categories_stmt = $pdo->query("SELECT * FROM categories WHERE is_active = TRUE ORDER BY strand_id ASC, name ASC");
    $categories = $categories_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $categories = [];
}

try {
    $exams_stmt = $pdo->query("SELECT e.*, s.name as strand_name FROM exams e LEFT JOIN strands s ON e.strand_id = s.id ORDER BY e.created_at DESC");
    $exams = $exams_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $exams = [];
}

try {
    $policies_stmt = $pdo->query("SELECT * FROM exam_policies ORDER BY created_at DESC");
    $policies = $policies_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $policies = [];
}

// Fetch questions with options for selected exam
$selected_strand_id = $_GET['strand_id'] ?? null;
$selected_exam_id = $_GET['exam_id'] ?? null;
$questions = [];
$selected_exam = null;
$strand_exams = [];

// If strand is selected, get all exams for that strand
if ($selected_strand_id) {
    try {
        $strand_exams_stmt = $pdo->prepare("SELECT * FROM exams WHERE strand_id = ? ORDER BY title ASC");
        $strand_exams_stmt->execute([$selected_strand_id]);
        $strand_exams = $strand_exams_stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $strand_exams = [];
    }
}

// If exam is selected, get exam details and questions
if ($selected_exam_id) {
    try {
        // Get exam details
        $exam_stmt = $pdo->prepare("SELECT * FROM exams WHERE id = ?");
        $exam_stmt->execute([$selected_exam_id]);
        $selected_exam = $exam_stmt->fetch(PDO::FETCH_ASSOC);
        
        // Get questions with options and category information
        $questions_stmt = $pdo->prepare("
            SELECT q.*, c.name as category_name,
                   GROUP_CONCAT(
                       CONCAT(qo.id, ':', qo.option_text, ':', qo.is_correct) 
                       ORDER BY qo.id SEPARATOR '|'
                   ) as options
            FROM questions q 
            LEFT JOIN question_options qo ON q.id = qo.question_id 
            LEFT JOIN categories c ON q.category_id = c.id
            WHERE q.exam_id = ? 
            GROUP BY q.id 
            ORDER BY q.id
        ");
        $questions_stmt->execute([$selected_exam_id]);
        $questions = $questions_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Parse options for each question
        foreach ($questions as &$question) {
            $question['parsed_options'] = [];
            if ($question['options']) {
                $option_parts = explode('|', $question['options']);
                foreach ($option_parts as $part) {
                    $option_data = explode(':', $part, 3);
                    if (count($option_data) >= 3) {
                        $question['parsed_options'][] = [
                            'id' => $option_data[0],
                            'text' => $option_data[1],
                            'is_correct' => $option_data[2]
                        ];
                    }
                }
            }
        }
    } catch (PDOException $e) {
        $questions = [];
        $selected_exam = null;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exam Management - Admin Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-50">
    <div class="flex h-screen">
        <!-- Sidebar -->
        <?php include __DIR__ . '/includes/sidebar.php'; ?>

        <!-- Main Content -->
        <main class="flex-1 flex flex-col bg-gray-50">
            <!-- Top Navigation -->
            <header class="bg-white shadow-sm border-b border-gray-200">
                <div class="px-6 py-4">
                    <div class="flex items-center justify-end">
                        <div class="flex items-center space-x-4">
                            <div class="relative">
                                <button id="profileDropdownBtn" class="flex items-center space-x-2 hover:bg-gray-50 rounded-lg px-2 py-1 transition-colors">
                                    <img src="<?php echo $__itProfileImg; ?>?v=<?php echo time(); ?>" 
                                         alt="Profile" class="w-8 h-8 rounded-full">
                                    <span class="text-sm font-medium text-gray-700"><?php echo htmlspecialchars($__itDisplayName); ?></span>
                                    <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                    </svg>
                                </button>
                                
                                <!-- Dropdown Menu -->
                                <div id="profileDropdown" class="hidden absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg border border-gray-200 z-50">
                                    <div class="py-1">
                                        <a href="account_settings.view.php" class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 transition-colors">
                                            <svg class="w-4 h-4 mr-3 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                            </svg>
                                            Settings
                                        </a>
                                        <a href="../../logout.php" class="flex items-center px-4 py-2 text-sm text-red-600 hover:bg-red-50 transition-colors">
                                            <svg class="w-4 h-4 mr-3 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                                            </svg>
                                            Logout
                                        </a>
                        </div>
                    </div>
                            </div>
                            </div>
                    </div>
                </div>
            </header>

            <!-- Content -->
            <div class="px-6 py-6">
                <?php
                $hero_title = 'Exam Management';
                $hero_subtitle = 'Create and manage exams and policies';
                $hero_right_image_src = '../../assets/gif/Angry Inside Out GIF by Disney Pixar.gif';
                include __DIR__ . '/includes/hero_banner.php';
                ?>
                <!-- Alerts -->
                <?php if ($success): ?>
                    <div class="mb-6 bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg">
                        <div class="flex items-center">
                            <i class="fas fa-check-circle mr-2"></i>
                            <?php echo htmlspecialchars($success); ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="mb-6 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg">
                        <div class="flex items-center">
                            <i class="fas fa-exclamation-circle mr-2"></i>
                            <?php echo htmlspecialchars($error); ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Tabs -->
                <div class="bg-white rounded-xl shadow-sm border border-gray-200">
                    <div class="border-b border-gray-200">
                        <nav class="flex">
                            <button onclick="switchTab('exam')" 
                                    class="tab-button px-6 py-4 text-sm font-medium border-b-2 <?php echo $active_tab === 'exam' ? 'border-green-500 text-green-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'; ?>">
                                <i class="fas fa-plus-circle mr-2"></i>Exam
                            </button>
                            <button onclick="switchTab('exam-list')" 
                                    class="tab-button px-6 py-4 text-sm font-medium border-b-2 <?php echo $active_tab === 'exam-list' ? 'border-green-500 text-green-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'; ?>">
                                <i class="fas fa-list mr-2"></i>Exam List
                            </button>
                            <button onclick="switchTab('exam-policy')" 
                                    class="tab-button px-6 py-4 text-sm font-medium border-b-2 <?php echo $active_tab === 'exam-policy' ? 'border-green-500 text-green-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'; ?>">
                                <i class="fas fa-gavel mr-2"></i>Exam Policy
                            </button>
                            <button onclick="switchTab('questions')" 
                                    class="tab-button px-6 py-4 text-sm font-medium border-b-2 <?php echo $active_tab === 'questions' ? 'border-green-500 text-green-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'; ?>">
                                <i class="fas fa-question-circle mr-2"></i>Questions
                            </button>
                        </nav>
                    </div>

                    <!-- Tab Content -->
                    <div class="p-6">
                        <!-- Exam Tab -->
                        <div id="exam-tab" class="tab-content <?php echo $active_tab === 'exam' ? '' : 'hidden'; ?>">
                            <h2 class="text-xl font-semibold text-gray-900 mb-4">Create New Exam</h2>
                            <form method="POST" class="space-y-6">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div>
                                        <label for="title" class="block text-sm font-medium text-gray-700 mb-2">Exam Title</label>
                                        <input type="text" id="title" name="title" required 
                                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent">
                                    </div>
                                    <div>
                                        <label for="strand_id" class="block text-sm font-medium text-gray-700 mb-2">Strand (Optional)</label>
                                        <select id="strand_id" name="strand_id" onchange="updateCategories()"
                                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent">
                                            <option value="">Select Strand</option>
                                            <?php foreach ($strands as $strand): ?>
                                                <option value="<?php echo $strand['id']; ?>"><?php echo htmlspecialchars($strand['name']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Categories <span class="text-red-500">*</span></label>
                                        <div id="category_checkboxes" class="border border-gray-300 rounded-lg p-3 max-h-40 overflow-y-auto">
                                            <p class="text-sm text-gray-500 mb-2">Select categories for this exam (required for question generation):</p>
                                            <div class="space-y-2">
                                                <!-- Categories will be populated here by JavaScript -->
                                            </div>
                                        </div>
                                    </div>
                                    <div>
                                        <label for="duration_minutes" class="block text-sm font-medium text-gray-700 mb-2">Duration (Minutes)</label>
                                        <input type="number" id="duration_minutes" name="duration_minutes" required min="1"
                                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent">
                                    </div>
                                    <div>
                                        <label for="total_questions" class="block text-sm font-medium text-gray-700 mb-2">Total Questions</label>
                                        <input type="number" id="total_questions" name="total_questions" required min="1"
                                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent">
                                    </div>
                                    <div>
                                        <label for="attempts_allowed" class="block text-sm font-medium text-gray-700 mb-2">Attempts Allowed</label>
                                        <input type="number" id="attempts_allowed" name="attempts_allowed" required min="1"
                                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent">
                                    </div>
                                    <div>
                                        <label for="passing_score" class="block text-sm font-medium text-gray-700 mb-2">Passing Score (%)</label>
                                        <input type="number" id="passing_score" name="passing_score" required min="1" max="100"
                                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent">
                                    </div>
                                </div>
                                <div>
                                    <label for="description" class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                                    <textarea id="description" name="description" rows="4"
                                              class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent"></textarea>
                                </div>
                                <div class="flex justify-end">
                                    <button type="submit" name="create_exam" 
                                            class="bg-green-500 text-white px-6 py-2 rounded-lg hover:bg-green-600 transition-colors font-medium">
                                        <i class="fas fa-plus mr-2"></i>Create Exam
                                    </button>
                                </div>
                            </form>
                        </div>

                        <!-- Exam List Tab -->
                        <div id="exam-list-tab" class="tab-content <?php echo $active_tab === 'exam-list' ? '' : 'hidden'; ?>">
                            <div class="flex justify-between items-center mb-4">
                                <h2 class="text-xl font-semibold text-gray-900">All Exams</h2>
                                <form method="POST" class="inline">
                                    <button type="submit" name="check_expired_exams" 
                                            class="px-4 py-2 bg-orange-500 text-white rounded-lg hover:bg-orange-600 transition-colors text-sm"
                                            title="Manually check and auto-submit expired exams">
                                        <i class="fas fa-clock mr-2"></i>Check Expired Exams
                                    </button>
                                </form>
                            </div>
                            <div class="overflow-x-auto">
                                <table class="w-full">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Exam</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Strand</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Duration</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Questions</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Attempts</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Passing Score</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Created</th>
                                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white divide-y divide-gray-200">
                                        <?php if (empty($exams)): ?>
                                            <tr>
                                                <td colspan="9" class="px-6 py-12 text-center text-gray-500">
                                                    <i class="fas fa-clipboard-list text-4xl mb-4 text-gray-300"></i>
                                                    <p class="text-lg">No exams found</p>
                                                    <p class="text-sm">Create your first exam using the Exam tab</p>
                                                </td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($exams as $exam): ?>
                                                <tr class="hover:bg-gray-50">
                                                    <td class="px-6 py-4">
                                                        <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($exam['title']); ?></div>
                                                        <?php if ($exam['description']): ?>
                                                            <div class="text-sm text-gray-500 max-w-xs truncate"><?php echo htmlspecialchars($exam['description']); ?></div>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="px-6 py-4 whitespace-nowrap">
                                                        <?php if ($exam['strand_name']): ?>
                                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                                                <?php echo htmlspecialchars($exam['strand_name']); ?>
                                                            </span>
                                                        <?php else: ?>
                                                            <span class="text-gray-400">No strand</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                        <?php echo $exam['duration_minutes']; ?> min
                                                    </td>
                                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                        <?php echo $exam['total_questions']; ?>
                                                    </td>
                                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                        <?php echo $exam['attempts_allowed']; ?>
                                                    </td>
                                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                        <?php echo $exam['passing_score']; ?>%
                                                    </td>
                                                    <td class="px-6 py-4 whitespace-nowrap">
                                                        <form method="POST" class="inline">
                                                            <input type="hidden" name="exam_id" value="<?php echo $exam['id']; ?>">
                                                            <button type="submit" name="toggle_exam_status" 
                                                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo $exam['is_active'] ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                                                <?php echo $exam['is_active'] ? 'Active' : 'Inactive'; ?>
                                                            </button>
                                                        </form>
                                                    </td>
                                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                        <?php echo date('M j, Y', strtotime($exam['created_at'])); ?>
                                                    </td>
                                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                                        <div class="flex space-x-2">
                                                            <button onclick="editExam(<?php echo $exam['id']; ?>)" 
                                                                    class="text-blue-600 hover:text-blue-900" 
                                                                    title="Edit Exam">
                                                                <i class="fas fa-edit"></i>
                                                            </button>
                                                        <button onclick="deleteExam(<?php echo $exam['id']; ?>, '<?php echo htmlspecialchars($exam['title']); ?>')" 
                                                                    class="text-red-600 hover:text-red-900"
                                                                    title="Delete Exam">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Exam Policy Tab -->
                        <div id="exam-policy-tab" class="tab-content <?php echo $active_tab === 'exam-policy' ? '' : 'hidden'; ?>">
                            <h2 class="text-xl font-semibold text-gray-900 mb-4">Exam Policies</h2>
                            
                            <!-- Add Policy Form -->
                            <div class="bg-gray-50 rounded-lg p-6 mb-6">
                                <h3 class="text-lg font-medium text-gray-900 mb-4">Create New Policy</h3>
                                <form method="POST" class="space-y-4">
                                    <div>
                                        <label for="policy_title" class="block text-sm font-medium text-gray-700 mb-2">Policy Title</label>
                                        <input type="text" id="policy_title" name="policy_title" required 
                                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent">
                                    </div>
                                    <div>
                                        <label for="policy_content" class="block text-sm font-medium text-gray-700 mb-2">Policy Content</label>
                                        <textarea id="policy_content" name="policy_content" rows="6" required
                                                  class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent"></textarea>
                                    </div>
                                    <div class="flex justify-end">
                                        <button type="submit" name="create_policy" 
                                                class="bg-green-500 text-white px-6 py-2 rounded-lg hover:bg-green-600 transition-colors font-medium">
                                            <i class="fas fa-plus mr-2"></i>Create Policy
                                        </button>
                                    </div>
                                </form>
                            </div>

                            <!-- Policies List -->
                            <div class="space-y-4">
                                <?php if (empty($policies)): ?>
                                    <div class="text-center py-12 text-gray-500">
                                        <i class="fas fa-gavel text-4xl mb-4 text-gray-300"></i>
                                        <p class="text-lg">No policies found</p>
                                        <p class="text-sm">Create your first policy using the form above</p>
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($policies as $policy): ?>
                                        <div class="bg-white border border-gray-200 rounded-lg p-6">
                                            <div class="flex justify-between items-start mb-4">
                                                <div class="flex-1">
                                                    <h4 class="text-lg font-semibold text-gray-900"><?php echo htmlspecialchars($policy['title']); ?></h4>
                                                    <p class="text-sm text-gray-500">Created on <?php echo date('M j, Y', strtotime($policy['created_at'])); ?></p>
                                                </div>
                                                <div class="flex items-center gap-2">
                                                    <form method="POST" class="inline">
                                                        <input type="hidden" name="policy_id" value="<?php echo $policy['id']; ?>">
                                                        <button type="submit" name="toggle_policy_status" 
                                                                class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo $policy['is_active'] ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                                            <?php echo $policy['is_active'] ? 'Active' : 'Inactive'; ?>
                                                        </button>
                                                    </form>
                                                    <button onclick="deletePolicy(<?php echo $policy['id']; ?>, '<?php echo htmlspecialchars($policy['title']); ?>')" 
                                                            class="text-red-600 hover:text-red-900 p-1">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="prose max-w-none">
                                                <p class="text-gray-700 whitespace-pre-line"><?php echo htmlspecialchars($policy['content']); ?></p>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Questions Tab -->
                        <div id="questions-tab" class="tab-content <?php echo $active_tab === 'questions' ? '' : 'hidden'; ?>">
                            <h2 class="text-xl font-semibold text-gray-900 mb-4">Exam Questions</h2>
                            
                            <!-- Strand Selection -->
                            <div class="mb-6">
                                <label for="strand_selector" class="block text-sm font-medium text-gray-700 mb-2">Select Strand</label>
                                <select id="strand_selector" onchange="viewStrandExams(this.value)" 
                                        class="w-full md:w-1/3 px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent">
                                    <option value="">Choose a strand...</option>
                                    <?php foreach ($strands as $strand): ?>
                                        <option value="<?php echo $strand['id']; ?>" <?php echo ($selected_strand_id == $strand['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($strand['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Exam Selection (only show if strand is selected) -->
                            <?php if ($selected_strand_id && !empty($strand_exams)): ?>
                                <div class="mb-6">
                                    <label for="exam_selector" class="block text-sm font-medium text-gray-700 mb-2">Select Exam</label>
                                    <select id="exam_selector" onchange="viewExamQuestions(<?php echo $selected_strand_id; ?>, this.value)" 
                                            class="w-full md:w-1/3 px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent">
                                        <option value="">Choose an exam...</option>
                                        <?php foreach ($strand_exams as $exam): ?>
                                            <option value="<?php echo $exam['id']; ?>" <?php echo ($selected_exam_id == $exam['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($exam['title']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            <?php elseif ($selected_strand_id && empty($strand_exams)): ?>
                                <div class="mb-6 bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                                    <div class="flex items-center">
                                        <i class="fas fa-exclamation-triangle text-yellow-500 mr-2"></i>
                                        <p class="text-yellow-700">No exams found for the selected strand.</p>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <?php if ($selected_exam): ?>
                                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-6">
                                    <div class="flex justify-between items-start">
                                        <div>
                                            <h3 class="text-lg font-semibold text-blue-900"><?php echo htmlspecialchars($selected_exam['title']); ?></h3>
                                            <p class="text-blue-700">Duration: <?php echo $selected_exam['duration_minutes']; ?> minutes | 
                                               Questions: <?php echo $selected_exam['total_questions']; ?> | 
                                               Passing Score: <?php echo $selected_exam['passing_score']; ?>%</p>
                                        </div>
                                        <a href="debug_questions.php?exam_id=<?php echo $selected_exam_id; ?>" 
                                           class="bg-blue-500 text-white px-3 py-1 rounded text-sm hover:bg-blue-600">
                                            Debug Questions
                                        </a>
                                    </div>
                                </div>

                                <?php if (empty($questions)): ?>
                                    <div class="text-center py-12 text-gray-500">
                                        <i class="fas fa-question-circle text-4xl mb-4 text-gray-300"></i>
                                        <p class="text-lg">No questions found for this exam</p>
                                        <p class="text-sm">Questions will be automatically generated when you create an exam</p>
                                    </div>
                                <?php elseif ($selected_exam['created_at'] < '2024-01-01'): ?>
                                    <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-6">
                                        <div class="flex items-center">
                                            <i class="fas fa-exclamation-triangle text-yellow-500 mr-2"></i>
                                            <div>
                                                <p class="text-yellow-700 font-medium">Old Exam Questions</p>
                                                <p class="text-yellow-600 text-sm">This exam was created before category-specific questions were implemented. Create a new exam to see category-specific questions.</p>
                                            </div>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <!-- Question Summary -->
                                    <?php
                                    $category_counts = [];
                                    foreach ($questions as $question) {
                                        $category = $question['category_name'] ?: 'No Category';
                                        $category_counts[$category] = ($category_counts[$category] ?? 0) + 1;
                                    }
                                    
                                    // Debug: Log questions found
                                    error_log("Found " . count($questions) . " questions for exam ID: " . $selected_exam_id);
                                    ?>
                                    <div class="bg-gray-50 border border-gray-200 rounded-lg p-4 mb-6">
                                        <h4 class="text-sm font-medium text-gray-900 mb-2">Question Distribution</h4>
                                        <div class="flex flex-wrap gap-2">
                                            <?php foreach ($category_counts as $category => $count): ?>
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                                    <?php echo htmlspecialchars($category); ?>: <?php echo $count; ?> question<?php echo $count > 1 ? 's' : ''; ?>
                                                </span>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                    
                                    <div class="space-y-6">
                                        <?php foreach ($questions as $index => $question): ?>
                                            <div class="bg-white border border-gray-200 rounded-lg p-6">
                                                <div class="flex items-start justify-between mb-4">
                                                    <div>
                                                        <h4 class="text-lg font-semibold text-gray-900">
                                                            Question <?php echo $index + 1; ?>
                                                        </h4>
                                                        <?php if ($question['category_name']): ?>
                                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800 mt-1">
                                                                <?php echo htmlspecialchars($question['category_name']); ?>
                                                            </span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                                        <?php echo $question['points']; ?> point<?php echo $question['points'] > 1 ? 's' : ''; ?>
                                                    </span>
                                                </div>
                                                
                                                <p class="text-gray-800 mb-4 text-lg"><?php echo htmlspecialchars($question['question_text']); ?></p>
                                                
                                                <div class="space-y-2">
                                                    <?php foreach ($question['parsed_options'] as $option_index => $option): ?>
                                                        <div class="flex items-center p-3 rounded-lg <?php echo $option['is_correct'] ? 'bg-green-50 border border-green-200' : 'bg-gray-50 border border-gray-200'; ?>">
                                                            <div class="flex-shrink-0 mr-3">
                                                                <span class="inline-flex items-center justify-center w-6 h-6 rounded-full text-xs font-medium <?php echo $option['is_correct'] ? 'bg-green-500 text-white' : 'bg-gray-300 text-gray-700'; ?>">
                                                                    <?php echo chr(65 + $option_index); ?>
                                                                </span>
                                                            </div>
                                                            <div class="flex-1">
                                                                <p class="text-gray-800"><?php echo htmlspecialchars($option['text']); ?></p>
                                                            </div>
                                                            <?php if ($option['is_correct']): ?>
                                                                <div class="flex-shrink-0 ml-3">
                                                                    <i class="fas fa-check-circle text-green-500"></i>
                                                                    <span class="text-green-600 text-sm font-medium ml-1">Correct</span>
                                                                </div>
                                                            <?php endif; ?>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            <?php else: ?>
                                <div class="text-center py-12 text-gray-500">
                                    <i class="fas fa-question-circle text-4xl mb-4 text-gray-300"></i>
                                    <p class="text-lg">Select an exam to view its questions</p>
                                    <p class="text-sm">Choose an exam from the dropdown above</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Delete Exam Modal -->
    <div id="deleteExamModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-xl shadow-xl max-w-md w-full">
                <div class="p-6">
                    <div class="flex items-center mb-4">
                        <div class="flex-shrink-0">
                            <i class="fas fa-exclamation-triangle text-red-500 text-2xl"></i>
                        </div>
                        <div class="ml-3">
                            <h3 class="text-lg font-semibold text-gray-900">Delete Exam</h3>
                        </div>
                    </div>
                    <p class="text-gray-600 mb-6">Are you sure you want to delete the exam "<span id="deleteExamName"></span>"? This action cannot be undone.</p>
                    <form method="POST" id="deleteExamForm">
                        <input type="hidden" name="exam_id" id="delete_exam_id">
                        <div class="flex justify-end gap-3">
                            <button type="button" onclick="closeDeleteExamModal()" 
                                    class="px-4 py-2 text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition-colors">
                                Cancel
                            </button>
                            <button type="submit" name="delete_exam" 
                                    class="px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 transition-colors">
                                Delete Exam
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Exam Modal -->
    <div id="editExamModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-xl shadow-xl max-w-2xl w-full">
                <div class="p-6">
                    <div class="flex items-center justify-between mb-6">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <i class="fas fa-edit text-blue-500 text-2xl"></i>
                            </div>
                            <div class="ml-3">
                                <h3 class="text-lg font-semibold text-gray-900">Edit Exam</h3>
                            </div>
                        </div>
                        <button onclick="closeEditExamModal()" class="text-gray-400 hover:text-gray-600">
                            <i class="fas fa-times text-xl"></i>
                        </button>
                    </div>
                    
                    <form method="POST" id="editExamForm">
                        <input type="hidden" name="exam_id" id="edit_exam_id">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                            <div>
                                <label for="edit_title" class="block text-sm font-medium text-gray-700 mb-2">Exam Title</label>
                                <input type="text" name="title" id="edit_title" required
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500">
                            </div>
                            <div>
                                <label for="edit_strand_id" class="block text-sm font-medium text-gray-700 mb-2">Strand</label>
                                <select name="strand_id" id="edit_strand_id"
                                        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500">
                                    <option value="">Select Strand</option>
                                    <?php foreach ($strands as $strand): ?>
                                        <option value="<?php echo $strand['id']; ?>"><?php echo htmlspecialchars($strand['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label for="edit_description" class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                            <textarea name="description" id="edit_description" rows="3"
                                      class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500"></textarea>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                            <div>
                                <label for="edit_duration" class="block text-sm font-medium text-gray-700 mb-2">Duration (minutes)</label>
                                <input type="number" name="duration_minutes" id="edit_duration" min="1" required
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500">
                            </div>
                            <div>
                                <label for="edit_attempts" class="block text-sm font-medium text-gray-700 mb-2">Attempts Allowed</label>
                                <input type="number" name="attempts_allowed" id="edit_attempts" min="1" required
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500">
                            </div>
                            <div>
                                <label for="edit_passing_score" class="block text-sm font-medium text-gray-700 mb-2">Passing Score (%)</label>
                                <input type="number" name="passing_score" id="edit_passing_score" min="0" max="100" required
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500">
                            </div>
                        </div>
                        
                        <div class="flex justify-end gap-3">
                            <button type="button" onclick="closeEditExamModal()" 
                                    class="px-4 py-2 text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition-colors">
                                Cancel
                            </button>
                            <button type="submit" name="update_exam" 
                                    class="px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 transition-colors">
                                Update Exam
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Policy Modal -->
    <div id="deletePolicyModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-xl shadow-xl max-w-md w-full">
                <div class="p-6">
                    <div class="flex items-center mb-4">
                        <div class="flex-shrink-0">
                            <i class="fas fa-exclamation-triangle text-red-500 text-2xl"></i>
                        </div>
                        <div class="ml-3">
                            <h3 class="text-lg font-semibold text-gray-900">Delete Policy</h3>
                        </div>
                    </div>
                    <p class="text-gray-600 mb-6">Are you sure you want to delete the policy "<span id="deletePolicyName"></span>"? This action cannot be undone.</p>
                    <form method="POST" id="deletePolicyForm">
                        <input type="hidden" name="policy_id" id="delete_policy_id">
                        <div class="flex justify-end gap-3">
                            <button type="button" onclick="closeDeletePolicyModal()" 
                                    class="px-4 py-2 text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200 transition-colors">
                                Cancel
                            </button>
                            <button type="submit" name="delete_policy" 
                                    class="px-4 py-2 bg-red-500 text-white rounded-lg hover:bg-red-600 transition-colors">
                                Delete Policy
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Sidebar toggle
        document.getElementById('sidebarToggle').addEventListener('click', function() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('-translate-x-full');
        });

        // Tab switching
        function switchTab(tabName) {
            // Hide all tab contents
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.add('hidden');
            });
            
            // Remove active class from all tab buttons
            document.querySelectorAll('.tab-button').forEach(button => {
                button.classList.remove('border-green-500', 'text-green-600');
                button.classList.add('border-transparent', 'text-gray-500');
            });
            
            // Show selected tab content
            document.getElementById(tabName + '-tab').classList.remove('hidden');
            
            // Add active class to selected tab button
            event.target.classList.remove('border-transparent', 'text-gray-500');
            event.target.classList.add('border-green-500', 'text-green-600');
        }

        // Delete exam function
        function deleteExam(id, name) {
            document.getElementById('delete_exam_id').value = id;
            document.getElementById('deleteExamName').textContent = name;
            document.getElementById('deleteExamModal').classList.remove('hidden');
        }

        function closeDeleteExamModal() {
            document.getElementById('deleteExamModal').classList.add('hidden');
        }

        // Edit exam function
        function editExam(id) {
            // Fetch exam data via AJAX
            fetch('exam.php?action=get_exam&id=' + id)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const exam = data.exam;
                        document.getElementById('edit_exam_id').value = exam.id;
                        document.getElementById('edit_title').value = exam.title;
                        document.getElementById('edit_strand_id').value = exam.strand_id || '';
                        document.getElementById('edit_description').value = exam.description || '';
                        document.getElementById('edit_duration').value = exam.duration_minutes;
                        document.getElementById('edit_attempts').value = exam.attempts_allowed;
                        document.getElementById('edit_passing_score').value = exam.passing_score;
                        document.getElementById('editExamModal').classList.remove('hidden');
                    } else {
                        alert('Error loading exam data');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error loading exam data');
                });
        }

        function closeEditExamModal() {
            document.getElementById('editExamModal').classList.add('hidden');
        }

        // Delete policy function
        function deletePolicy(id, name) {
            document.getElementById('delete_policy_id').value = id;
            document.getElementById('deletePolicyName').textContent = name;
            document.getElementById('deletePolicyModal').classList.remove('hidden');
        }

        function closeDeletePolicyModal() {
            document.getElementById('deletePolicyModal').classList.add('hidden');
        }

        // Close modals when clicking outside
        document.getElementById('deleteExamModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeDeleteExamModal();
            }
        });

        document.getElementById('deletePolicyModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeDeletePolicyModal();
            }
        });

        document.getElementById('editExamModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeEditExamModal();
            }
        });

        // Add close button functionality to alerts
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.bg-green-50, .bg-red-50');
            alerts.forEach(alert => {
                // Add close button to each alert
                const closeButton = document.createElement('button');
                closeButton.innerHTML = '<i class="fas fa-times"></i>';
                closeButton.className = 'ml-auto text-gray-400 hover:text-gray-600';
                closeButton.onclick = function() {
                    alert.style.transition = 'opacity 0.5s';
                    alert.style.opacity = '0';
                    setTimeout(() => alert.remove(), 500);
                };
                
                // Find the alert content div and add close button
                const alertContent = alert.querySelector('div');
                if (alertContent) {
                    alertContent.style.display = 'flex';
                    alertContent.style.alignItems = 'center';
                    alertContent.appendChild(closeButton);
                }
            });
        });

        // View strand exams function
        function viewStrandExams(strandId) {
            if (strandId) {
                window.location.href = 'exam.php?tab=questions&strand_id=' + strandId;
            } else {
                window.location.href = 'exam.php?tab=questions';
            }
        }

        // View exam questions function
        function viewExamQuestions(strandId, examId) {
            if (examId) {
                window.location.href = 'exam.php?tab=questions&strand_id=' + strandId + '&exam_id=' + examId;
            } else {
                window.location.href = 'exam.php?tab=questions&strand_id=' + strandId;
            }
        }

        // Update categories based on selected strand
        function updateCategories() {
            const strandId = document.getElementById('strand_id').value;
            const categoryContainer = document.getElementById('category_checkboxes');
            const categoryList = categoryContainer.querySelector('.space-y-2');
            
            // Clear existing checkboxes
            categoryList.innerHTML = '';
            
            if (strandId) {
                // Filter categories by selected strand
                const categories = <?php echo json_encode($categories); ?>;
                const filteredCategories = categories.filter(cat => cat.strand_id == strandId);
                
                if (filteredCategories.length === 0) {
                    categoryList.innerHTML = '<p class="text-sm text-gray-500 italic">No categories available for this strand.</p>';
                } else {
                    filteredCategories.forEach(category => {
                        const checkboxDiv = document.createElement('div');
                        checkboxDiv.className = 'flex items-center';
                        checkboxDiv.innerHTML = `
                            <input type="checkbox" id="category_${category.id}" name="category_ids[]" value="${category.id}" 
                                   class="h-4 w-4 text-green-600 focus:ring-green-500 border-gray-300 rounded">
                            <label for="category_${category.id}" class="ml-2 text-sm text-gray-700">${category.name}</label>
                        `;
                        categoryList.appendChild(checkboxDiv);
                    });
                }
            } else {
                categoryList.innerHTML = '<p class="text-sm text-gray-500 italic">Please select a strand first.</p>';
            }
        }

        // Validate form before submission
        function validateExamForm() {
            const categoryCheckboxes = document.querySelectorAll('input[name="category_ids[]"]:checked');
            if (categoryCheckboxes.length === 0) {
                alert('Please select at least one category for question generation.');
                return false;
            }
            return true;
        }

        // Set active tab on page load
        document.addEventListener('DOMContentLoaded', function() {
            const activeTab = '<?php echo $active_tab; ?>';
            if (activeTab !== 'exam') {
                switchTab(activeTab);
                // Update the button appearance
                document.querySelectorAll('.tab-button').forEach(button => {
                    if (button.textContent.toLowerCase().includes(activeTab.replace('-', ' '))) {
                        button.classList.remove('border-transparent', 'text-gray-500');
                        button.classList.add('border-green-500', 'text-green-600');
                    }
                });
            }
            
            // Update categories when strand changes
            document.getElementById('strand_id').addEventListener('change', updateCategories);
            
            // Add form validation
            const examForm = document.querySelector('form[method="POST"]');
            if (examForm) {
                examForm.addEventListener('submit', function(e) {
                    if (!validateExamForm()) {
                        e.preventDefault();
                    }
                });
            }
            
            // Initial call to populate categories if a strand is already selected
            updateCategories();
        });
        // Profile Dropdown Toggle
        document.getElementById('profileDropdownBtn').addEventListener('click', function(e) {
            e.stopPropagation();
            const dropdown = document.getElementById('profileDropdown');
            dropdown.classList.toggle('hidden');
        });

        // Close dropdown when clicking outside
        document.addEventListener('click', function(e) {
            const dropdown = document.getElementById('profileDropdown');
            const button = document.getElementById('profileDropdownBtn');
            if (!button.contains(e.target) && !dropdown.contains(e.target)) {
                dropdown.classList.add('hidden');
            }
        });
    </script>
</body>
</html>
