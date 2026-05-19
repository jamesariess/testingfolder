"<!DOCTYPE html>
<html lang=\"en\">
<head>
    <meta charset=\"UTF-8\">
    <meta name=\"viewport\" content=\"width=device-width, initial-scale=1.0\">
    <meta name=\"description\" content=\"Secure Authentication System\">
    <meta name=\"theme-color\" content=\"#4f46e5\">
    <title><?= isset($pageTitle) ? e($pageTitle) . ' - ' : '' ?>SecureAuth</title>
    
    <!-- Tailwind CSS via CDN -->
    <script src=\"https://cdn.tailwindcss.com\"></script>
    
    <!-- Google Fonts -->
    <link rel=\"preconnect\" href=\"https://fonts.googleapis.com\">
    <link rel=\"preconnect\" href=\"https://fonts.gstatic.com\" crossorigin>
    <link href=\"https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap\" rel=\"stylesheet\">
    
    <!-- Font Awesome -->
    <link rel=\"stylesheet\" href=\"https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css\">
    
    <!-- Custom CSS -->
    <link rel=\"stylesheet\" href=\"assets/css/style.css\">
    
    <!-- Tailwind Config -->
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                    },
                    colors: {
                        primary: {
                            50: '#eef1ff',
                            100: '#e0e7ff',
                            200: '#c7d2fe',
                            300: '#a5b4fc',
                            400: '#818cf8',
                            500: '#6366f1',
                            600: '#4f46e5',
                            700: '#4338ca',
                            800: '#3730a3',
                            900: '#312e81',
                            950: '#1e1b4b',
                        },
                        dark: {
                            900: '#0f172a',
                            800: '#1e293b',
                            700: '#334155',
                            600: '#475569',
                        }
                    },
                    backdropBlur: {
                        xs: '2px',
                    }
                }
            }
        }
    </script>
</head>
<body class=\"<?= isset($bodyClass) ? $bodyClass : 'bg-gray-50 dark:bg-dark-900 font-sans antialiased' ?>\">
    
    <!-- Toast Notifications -->
    <div id=\"toast-container\" class=\"fixed top-4 right-4 z-50 space-y-3\"></div>
    
    <?php
    // Display flash messages
    $flashTypes = ['success', 'error', 'warning', 'info'];
    foreach ($flashTypes as $type) {
        $message = get_flash($type);
        if ($message) {
            $bgColor = ['success' => 'green', 'error' => 'red', 'warning' => 'yellow', 'info' => 'blue'][$type];
            echo '<script>showToast(\"' . addslashes($message) . '\", \"' . $type . '\", \"' . $bgColor . '\")</script>';
        }
    }
    ?>"