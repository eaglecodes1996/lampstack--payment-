<?php
/**
 * Application Workflow Progress Component
 * Shows visual progress through the 6-step application process
 */

function renderApplicationWorkflow($currentStep = 1) {
    $steps = [
        1 => [
            'title' => 'Project Details',
            'icon' => '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>',
            'description' => 'Study Information'
        ],
        2 => [
            'title' => 'Eligibility',
            'icon' => '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>',
            'description' => 'Requirements Check'
        ],
        3 => [
            'title' => 'Personal Info',
            'icon' => '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>',
            'description' => 'Your Details'
        ],
        4 => [
            'title' => 'Source',
            'icon' => '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"></path></svg>',
            'description' => 'How You Found Us'
        ],
        5 => [
            'title' => 'Consent',
            'icon' => '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>',
            'description' => 'Data Protection'
        ],
        6 => [
            'title' => 'Submit',
            'icon' => '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path></svg>',
            'description' => 'Final Review'
        ]
    ];
    
    echo '<div class="bg-white border-b border-gray-200 py-6 mb-8">';
    echo '<div class="max-w-4xl mx-auto px-4">';
    echo '<div class="flex items-center justify-between">';
    
    foreach ($steps as $stepNumber => $step) {
        $isCompleted = $stepNumber < $currentStep;
        $isCurrent = $stepNumber == $currentStep;
        $isUpcoming = $stepNumber > $currentStep;
        
        // Step container
        echo '<div class="flex flex-col items-center relative">';
        
        // Step circle with icon
        if ($isCompleted) {
            // Completed step - green with checkmark
            echo '<div class="w-12 h-12 bg-green-500 text-white rounded-full flex items-center justify-center mb-2 relative z-10">';
            echo '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">';
            echo '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>';
            echo '</svg>';
            echo '</div>';
        } elseif ($isCurrent) {
            // Current step - blue with border
            echo '<div class="w-12 h-12 bg-blue-600 text-white rounded-full flex items-center justify-center mb-2 relative z-10 ring-4 ring-blue-200">';
            echo $step['icon'];
            echo '</div>';
        } else {
            // Upcoming step - gray
            echo '<div class="w-12 h-12 bg-gray-300 text-gray-600 rounded-full flex items-center justify-center mb-2 relative z-10">';
            echo $step['icon'];
            echo '</div>';
        }
        
        // Step title and description
        echo '<div class="text-center">';
        echo '<div class="text-sm font-medium ' . ($isCurrent ? 'text-blue-600' : ($isCompleted ? 'text-green-600' : 'text-gray-500')) . '">';
        echo htmlspecialchars($step['title']);
        echo '</div>';
        echo '<div class="text-xs text-gray-500 mt-1">';
        echo htmlspecialchars($step['description']);
        echo '</div>';
        echo '</div>';
        
        echo '</div>';
        
        // Connection line (except for last step)
        if ($stepNumber < count($steps)) {
            echo '<div class="flex-1 h-0.5 ' . ($stepNumber < $currentStep ? 'bg-green-500' : 'bg-gray-300') . ' mx-4 mt-6"></div>';
        }
    }
    
    echo '</div>';
    echo '</div>';
    echo '</div>';
}
?>