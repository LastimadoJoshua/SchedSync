<style>
    /* ================== SUBJECT & SECTION OVERVIEW SECTION ================ */
     /* Header */
     .date-container {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 1rem;
        background: #fff;
        border-radius: 0.5rem;
        flex-wrap: nowrap;
        overflow-x: auto;
        white-space: nowrap;
     }

     .date-container h2 {
        font-size: 1.25rem;
        font-weight: 600;
        margin-bottom: 0.3rem;
     }
 
     .date-container p {
        font-size: 0.9rem;
        color: #6c757d;
     }
    
     /* Search Bar */
     .search-bar {
        max-width: 300px;
        width: 100%;
     }

     .search-bar input {
        border: 1px solid #d6e9c6;
        border-radius: 20px;
        padding: 0.5rem 1rem;
        font-size: 0.9rem;
        transition: all 0.3s ease;
     }

     .search-bar input:focus {
        outline: none;
        border-color: #60592cff;
        box-shadow: 0 0 0 0.2rem rgba(96, 89, 44, 0.15);
     }

     /* Subject Table */
     .subject-table-container {
        background: #fff;
        border-radius: 10px;
        overflow: hidden;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08);
        border: 1px solid #bccdbeff;
     }

     .subject-table {
        width: 100%;
        margin: 0;
        border-collapse: collapse;
     }

     .subject-table thead {
        background-color: #60592cff;
        color: white;
     }

     .subject-table thead th {
        padding: 1rem;
        font-weight: 600;
        text-align: left;
        border: none;
        white-space: nowrap;
     }

     .subject-table tbody tr.subject-row {
        border-bottom: 1px solid #e9ecef;
        transition: background-color 0.2s ease;
        cursor: pointer;
     }

     .subject-table tbody tr.subject-row:hover {
        background-color: #f7fff7ff;
     }

     .subject-table tbody td {
        padding: 1rem;
        color: #333;
        vertical-align: middle;
     }

     .subject-table tbody td:first-child {
        font-weight: 600;
        color: #1a571c;
     }

     /* Toggle Icon */
     .toggle-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 24px;
        height: 24px;
        border-radius: 50%;
        background-color: #deead2ff;
        color: #1a571c;
        transition: all 0.3s ease;
        margin-right: 0.5rem;
     }

     .subject-row.expanded .toggle-icon {
        transform: rotate(90deg);
        background-color: #1a571c;
        color: white;
     }

     /* Dropdown Details Row */
     .details-row {
        display: none;
        background-color: #f7fff7ff;
     }

     .details-row.show {
        display: table-row;
     }

     .details-row td {
        padding: 0 !important;
        border-bottom: 1px solid #e9ecef;
     }

     .details-content {
        padding: 1.5rem;
        background: linear-gradient(135deg, #f7fff7ff 0%, #ffffff 100%);
     }

     .section-details {
        background: white;
        border: 1px solid #d6e9c6;
        border-radius: 8px;
        padding: 1rem;
        margin-bottom: 0.75rem;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
     }

     .section-details:last-child {
        margin-bottom: 0;
     }

     .section-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 0.75rem;
        padding-bottom: 0.75rem;
        border-bottom: 2px solid #deead2ff;
     }

     .section-name {
        font-weight: 600;
        color: #1a571c;
        font-size: 1.05rem;
     }

     .student-count {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        padding: 0.25rem 0.75rem;
        border-radius: 15px;
        font-size: 0.85rem;
        font-weight: 600;
        background-color: #deead2ff;
        color: #1a571c;
     }

     /* Schedule Item for Multiple Schedules */
     .schedule-item {
        margin-bottom: 0.75rem;
        padding: 0.75rem;
        background: #f8f9fa;
        border-radius: 6px;
        border-left: 3px solid #60592cff;
     }

     .schedule-item:last-child {
        margin-bottom: 0;
     }

     .section-info {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 0.75rem;
     }

     .info-item {
        display: flex;
        flex-direction: column;
        gap: 0.25rem;
     }

     .info-label {
        font-size: 0.8rem;
        color: #6c757d;
        font-weight: 500;
     }

     .info-value {
        font-size: 0.95rem;
        color: #333;
        font-weight: 600;
     }

     .day-badge {
        display: inline-block;
        padding: 0.25rem 0.5rem;
        border-radius: 5px;
        font-size: 0.8rem;
        font-weight: 600;
        margin-right: 0.25rem;
        background-color: #deead2ff;
        color: #1a571c;
     }

     /* Total Sections Badge */
     .total-sections {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        padding: 0.25rem 0.75rem;
        border-radius: 15px;
        font-size: 0.85rem;
        font-weight: 600;
        background-color: #60592cff;
        color: white;
     }

    /*================== Mobile Responsiveness=========================*/
     @media (max-width: 992px) {
        .subject-table thead th,
        .subject-table tbody td {
            padding: 0.75rem;
            font-size: 0.9rem;
        }

        .section-info {
            grid-template-columns: 1fr;
        }
     }

     @media (max-width: 768px) {
        .subject-table-container {
            display: none;
        }

        .subject-cards-container {
            display: block !important;
        }
        
        .date-container {
            flex-direction: column;
            align-items: flex-start !important;
            gap: 1rem;
        }
        
        .search-bar {
            max-width: 100%;
        }
     }

    /* Mobile Card View */
     .subject-cards-container {
        display: none;
     }

     .subject-card {
        background: #fff;
        border: 1px solid #d6e9c6;
        border-radius: 10px;
        padding: 1rem;
        margin-bottom: 1rem;
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.05);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
     }

     .subject-card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 1rem;
        background: linear-gradient(135deg, #f7fff7ff, #ffffff);
        border-radius: 8px;
        margin-bottom: 1rem;
        cursor: pointer;
        transition: all 0.3s ease;
     }

     .subject-card-header:hover {
        background: linear-gradient(135deg, #deead2ff, #f7fff7ff);
     }

     .subject-card-left {
        display: flex;
        flex-direction: column;
        gap: 0.25rem;
     }

     .subject-card-title {
        margin: 0;
        font-size: 1.1rem;
        font-weight: 600;
        color: #333;
     }

     .subject-card-code {
        font-size: 0.85rem;
        color: #6c757d;
     }

     .card-toggle-icon {
        transition: transform 0.3s ease;
        color: #1a571c;
        font-size: 1.2rem;
     }

     .subject-card.expanded .card-toggle-icon {
        transform: rotate(90deg);
     }

     .subject-card-body {
        display: none;
        padding-top: 0.5rem;
     }

     .subject-card.expanded .subject-card-body {
        display: block;
     }

     @media (max-width: 576px) {
        .subject-card {
            padding: 0.75rem;
        }

        .subject-card-title {
            font-size: 1rem;
        }

        .section-details {
            padding: 0.75rem;
        }
     }
</style>

<!-- ========================= SUBJECT & SECTION OVERVIEW SECTION ========================= -->

<div class="container-fluid mt-4">
    <!-- Header -->
    <div id="formContainer" class="p-1 border bg-white rounded mb-4">
        <div class="date-container d-flex justify-content-between align-items-center p-3 shadow-sm rounded">
            <!-- Left Side -->
            <div class="date-left">
                <h2 class="h5 d-flex align-items-center mb-1">
                    <i class="bi bi-book-half"></i> Subject & Section Overview
                </h2>                  
            </div>     
            <!-- Searchbar --> 
            <div class="search-bar">
                <input type="text" id="subjectSearch" class="form-control" placeholder="Search subjects...">
            </div>
        </div>
    </div>

    <!-- Desktop Table View -->
    <div class="subject-table-container">
        <table class="subject-table">
            <thead>
                <tr>
                    <th>Subject</th>
                    <th>Subject Code</th>
                    <th>Total Sections</th>
                </tr>
            </thead>
            <tbody id="subjectTable">
                <?php
                // Example structure for sections with multiple schedules
                $subjects = [
                    [
                        "name" => "Programming Fundamentals",
                        "code" => "CS101",
                        "sections" => [
                            [
                                "name" => "BSIT 1A",
                                "schedules" => [
                                    ["days" => ["Mon"], "time" => "8:00 AM - 10:00 AM", "room" => "Lab 301"],
                                    ["days" => ["Wed"], "time" => "10:00 AM - 12:00 PM", "room" => "Lab 302"]
                                ]
                            ],
                            [
                                "name" => "BSIT 1B",
                                "schedules" => [
                                    ["days" => ["Tue", "Thu"], "time" => "10:00 AM - 12:00 PM", "room" => "Lab 302"]
                                ]
                            ]
                        ]
                    ],
                    [
                        "name" => "Data Structures",
                        "code" => "CS201",
                        "sections" => [
                            [
                                "name" => "BSCS 2A",
                                "schedules" => [
                                    ["days" => ["Mon", "Wed"], "time" => "1:00 PM - 3:00 PM", "room" => "Lab 303"],
                                    ["days" => ["Fri"], "time" => "2:00 PM - 4:00 PM", "room" => "Lab 304"]
                                ]
                            ]
                        ]
                    ],
                    [
                        "name" => "Web Development",
                        "code" => "IT202",
                        "sections" => [
                            [
                                "name" => "BSIT 2A",
                                "schedules" => [
                                    ["days" => ["Mon"], "time" => "9:00 AM - 11:00 AM", "room" => "Lab 305"],
                                    ["days" => ["Wed"], "time" => "1:00 PM - 3:00 PM", "room" => "Lab 306"]
                                ]
                            ]
                        ]
                    ]
                ];

                foreach ($subjects as $index => $subject) {
                    $totalSections = count($subject['sections']);
                    
                    echo "
                    <tr class='subject-row' data-index='{$index}' data-subject-name='{$subject['name']}' data-subject-code='{$subject['code']}'>
                        <td>
                            <i class='bi bi-chevron-right toggle-icon'></i>
                            {$subject['name']}
                        </td>
                        <td>{$subject['code']}</td>
                        <td><span class='total-sections'><i class='bi bi-collection'></i> {$totalSections}</span></td>
                    </tr>
                    <tr class='details-row' data-index='{$index}'>
                        <td colspan='3'>
                            <div class='details-content'>";
                    
                    foreach ($subject['sections'] as $section) {
                        echo "
                                <div class='section-details'>
                                    <div class='section-header'>
                                        <span class='section-name'>{$section['name']}</span>
                                    </div>";
                        
                        // Loop through multiple schedules
                        foreach ($section['schedules'] as $schedule) {
                            $daysHtml = implode('', array_map(fn($day) => "<span class='day-badge'>{$day}</span>", $schedule['days']));
                            echo "
                                    <div class='schedule-item'>
                                        <div class='section-info'>
                                            <div class='info-item'>
                                                <span class='info-label'>Days</span>
                                                <span class='info-value'>{$daysHtml}</span>
                                            </div>
                                            <div class='info-item'>
                                                <span class='info-label'>Time</span>
                                                <span class='info-value'>{$schedule['time']}</span>
                                            </div>
                                            <div class='info-item'>
                                                <span class='info-label'>Room</span>
                                                <span class='info-value'>{$schedule['room']}</span>
                                            </div>
                                        </div>
                                    </div>";
                        }
                        
                        echo "
                                </div>";
                    }
                    
                    echo "
                            </div>
                        </td>
                    </tr>";
                }
                ?>
            </tbody>
        </table>
    </div>

    <!-- Mobile Card View -->
    <div class="subject-cards-container">
        <?php
        foreach ($subjects as $index => $subject) {
            $totalSections = count($subject['sections']);
            
            echo "
            <div class='subject-card' data-index='{$index}' data-subject-name='{$subject['name']}' data-subject-code='{$subject['code']}'>
                <div class='subject-card-header'>
                    <div class='subject-card-left'>
                        <h5 class='subject-card-title'>{$subject['name']}</h5>
                        <span class='subject-card-code'>{$subject['code']}</span>
                        <div class='mt-2'>
                            <span class='total-sections'><i class='bi bi-collection'></i> {$totalSections}</span>
                        </div>
                    </div>
                    <i class='bi bi-chevron-right card-toggle-icon'></i>
                </div>
                <div class='subject-card-body'>";
            
            foreach ($subject['sections'] as $section) {
                echo "
                    <div class='section-details'>
                        <div class='section-header'>
                            <span class='section-name'>{$section['name']}</span>
                        </div>";
                
                foreach ($section['schedules'] as $schedule) {
                    $daysHtml = implode('', array_map(fn($day) => "<span class='day-badge'>{$day}</span>", $schedule['days']));
                    echo "
                        <div class='schedule-item'>
                            <div class='section-info'>
                                <div class='info-item'>
                                    <span class='info-label'>Days</span>
                                    <span class='info-value'>{$daysHtml}</span>
                                </div>
                                <div class='info-item'>
                                    <span class='info-label'>Time</span>
                                    <span class='info-value'>{$schedule['time']}</span>
                                </div>
                                <div class='info-item'>
                                    <span class='info-label'>Room</span>
                                    <span class='info-value'>{$schedule['room']}</span>
                                </div>
                            </div>
                        </div>";
                }
                
                echo "
                    </div>";
            }
            
            echo "
                </div>
            </div>";
        }
        ?>
    </div>
</div>

<script>
    /* Toggle Details for Desktop Table - Using Event Delegation */
    document.addEventListener('DOMContentLoaded', function() {
        const tableBody = document.getElementById('subjectTable');
        
        if (tableBody) {
            tableBody.addEventListener('click', function(e) {
                const subjectRow = e.target.closest('.subject-row');
                if (!subjectRow) return;
                
                const index = subjectRow.getAttribute('data-index');
                const detailsRow = document.querySelector(`.details-row[data-index="${index}"]`);
                
                if (!detailsRow) return;
                
                // Check if this row is currently expanded
                const isExpanded = subjectRow.classList.contains('expanded');
                
                // Close all rows
                document.querySelectorAll('.subject-row').forEach(row => {
                    row.classList.remove('expanded');
                });
                document.querySelectorAll('.details-row').forEach(row => {
                    row.classList.remove('show');
                });
                
                // If it wasn't expanded, open it
                if (!isExpanded) {
                    subjectRow.classList.add('expanded');
                    detailsRow.classList.add('show');
                }
            });
        }
        
        /* Toggle Details for Mobile Cards */
        const cardsContainer = document.querySelector('.subject-cards-container');
        
        if (cardsContainer) {
            cardsContainer.addEventListener('click', function(e) {
                const cardHeader = e.target.closest('.subject-card-header');
                if (!cardHeader) return;
                
                const card = cardHeader.closest('.subject-card');
                const index = card.getAttribute('data-index');
                
                // Check if this card is currently expanded
                const isExpanded = card.classList.contains('expanded');
                
                // Close all cards
                document.querySelectorAll('.subject-card').forEach(c => {
                    c.classList.remove('expanded');
                });
                
                // If it wasn't expanded, open it
                if (!isExpanded) {
                    card.classList.add('expanded');
                }
            });
        }
    });

    /* Search Functionality */
    window.addEventListener('load', function() {
        const searchInput = document.getElementById('subjectSearch');
        
        if (searchInput) {
            searchInput.addEventListener('input', function(e) {
                const searchValue = e.target.value.toLowerCase().trim();
                
                // Search in table (desktop view)
                const tableRows = document.querySelectorAll('.subject-row');
                tableRows.forEach(row => {
                    const subjectName = (row.dataset.subjectName || '').toLowerCase();
                    const subjectCode = (row.dataset.subjectCode || '').toLowerCase();
                    
                    const shouldShow = searchValue === '' || 
                                     subjectName.includes(searchValue) ||
                                     subjectCode.includes(searchValue);
                    
                    row.style.display = shouldShow ? '' : 'none';
                    // Also hide/show the corresponding details row
                    const index = row.getAttribute('data-index');
                    const detailsRow = document.querySelector(`.details-row[data-index="${index}"]`);
                    if (detailsRow) {
                        detailsRow.style.display = shouldShow ? '' : 'none';
                    }
                });
                
                // Search in cards (mobile view)
                const cards = document.querySelectorAll('.subject-card');
                cards.forEach(card => {
                    const subjectName = (card.dataset.subjectName || '').toLowerCase();
                    const subjectCode = (card.dataset.subjectCode || '').toLowerCase();
                    
                    const shouldShow = searchValue === '' || 
                                     subjectName.includes(searchValue) ||
                                     subjectCode.includes(searchValue);
                    
                    card.style.display = shouldShow ? 'block' : 'none';
                });
            });
        }
    });
</script>