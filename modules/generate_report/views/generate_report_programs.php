<?php
require_once __DIR__ . "/../../../core/config.php";
require_once PROJECT_PATH . "/j_conn.php";
require_once PROJECT_PATH . "/auth.php";
require_once PROJECT_PATH . "/access_check.php";
require_once PROJECT_PATH . "/functions.php";

// Check if user's college/program is hidden
checkUserAccess($con);
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>BRIDGE</title>
        <!-- Correct jQuery CDN -->
        <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
        <!-- Correct DataTables JS CDN -->
        <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
        <!-- Correct DataTables CSS CDN 
        <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css" />-->
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
        <!-- Google Fonts - Libre Baskerville for footer -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Libre+Baskerville:ital,wght@0,400;0,700;1,400&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="modules/generate_report/css/generate_report.css">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/nprogress/0.2.0/nprogress.min.css">
        <script src="https://cdnjs.cloudflare.com/ajax/libs/nprogress/0.2.0/nprogress.min.js"></script>
        <!-- Bootstrap 5.3.3 CSS -->
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
        <link rel="shortcut icon" href="Pictures/favicon.ico" type="image/x-icon">
    </head>
    <body>
        <header class="top-header">
            <a href="home">
                <img src="Pictures/white_logo.png" alt="MCU Logo" class="logo img-fluid">
            </a>
        </header>

        <h2 class="headings">Generate Report</h2>

        <div class="button-container">
            <a href="generate-report-filter" class="control return-btn back-page" title="Return to Filter Students">
                <i class="bi bi-arrow-return-left"></i>Return
            </a>
            <button onclick="openStatisticalToolModal()" class="primary-button select-tool-btn" title="Compare Students">
                <i class="bi bi-bar-chart-line"></i>Select Statistical Tool</button>
            <button id="printBtn" class="primary-button print-btn" title="Print Report">
                <i class="bi bi-printer"></i> Print
            </button>
            <div class="export-dropdown">
                <button class="primary-button export-btn" id="exportDropdownBtn" type="button">
                    <i class="bi bi-download"></i> Export
                    <i class="bi bi-caret-down"></i>
                </button>
                <div class="export-menu" id="exportMenu">
                    <button class="export-option" id="exportPdfDropdownBtn">
                        <i class="bi bi-file-earmark-pdf"></i> Export as PDF
                    </button>
                    <!--button class="export-option" id="exportWordDropdownBtn">
                    <i class="bi bi-file-earmark-word"></i> Export as Word
                    </button-->
                </div>
            </div>
        </div>

        <!-- Scroll Notification Banner -->
        <div id="scrollNotification" class="scroll-notification">
            <i class="bi bi-arrow-left-right icon"></i>
            <span>Swipe right or scroll horizontally to view full report</span>
            <button class="close-btn" onclick="hideScrollNotification()">&times;</button>
        </div>

        <div class="report-wrapper hidden" id="reportWrapper">
            <div id="report">
                
                <header class="report-header">
                    <div class="header-logos">
                        <!-- Logo on the left top -->
                        <img src="assets/img/formal.png" alt="Formal Logo" class="report-logo">
                    </div>
                    
                    <!-- Keep generatedAt accessible for JavaScript -->
                    <span id="generatedAt" style="display: none;"></span>
                </header>
                <section class="section">
        
                    <!-- Report Title and Meta Information -->
                    <div id="reportMetaInfo" class="hidden">
                        <div class="title">BRIDGE Statistical Report</div>
                        <div class="meta">Time Created: <span id="generatedAtDisplay"></span></div>
                        <div class="meta">Generated by: 
                            <?php 
                                if (isset($_SESSION['firstname'], $_SESSION['lastname'])) {
                                    echo $_SESSION['firstname'] . ' ' . $_SESSION['lastname'];
                                } else {
                                    echo 'User'; 
                                }
                            ?>
                        </div>
                    </div>
                    
                    <!-- Report Summary -->
                    <div id="reportSummary"></div>
                    
                    <div id="generatedReport" class="hidden generated-report">
                        <h2>Generated Report:</h2>
                        <div id="generatedReportSummary" class="report-summary"></div>
                        <div id="reportChart" class="chart"></div>
                    </div>
                </section>

                <footer class="report-footer">
                    <div class="footer-container">
                        <div class="footer-right" style="flex: 1 1 100%; width: 100%;">
                            <div class="footer-right-content">
                                <div class="footer-address">EDSA, Caloocan City 1400</div>
                                <div class="footer-phone">+63 2 8364-10-71 to 78</div>
                                <div class="footer-email-right">hello@mcu.edu.ph</div>
                            </div>
                            <div class="footer-website">www.mcu.edu.ph</div>
                            <div class="footer-qr">
                                <img src="assets/img/qr.png" alt="QR Code" class="qr-code">
                            </div>
                        </div>
                    </div>
                </footer>
            </div>
        </div>

        <!-- Statistical Tool Selection Modal -->
        <div id="statisticalToolModal" class="modal">
            <div class="modal-content">
                <h2 class="modal-header">Statistical Analysis Configuration</h2>
                <div class="form-container">

                    <div id="fieldSelectionDescriptive">
                        <!-- Field 0 Selection -->
                        <div class="field-group">
                            <h4>Variable</h4>
                            <div class="form-group">
                                <label for="field0Category">Category:</label>
                                <select id="field0Category" onchange="handleField0CategoryChange()">
                                    <option value="" disabled>Select</option>
                                    <option value="studentInfo">Student Information</option>
                                    <option value="academicProfile">Academic Profile</option>
                                    <option value="programMetrics">Program Metrics</option>
                                </select>
                            </div>

                            <!-- Student Info Fields -->
                            <div id="field0StudentInfo" class="form-group hidden">
                                <label for="field0StudentField">Field:</label>
                                <select id="field0StudentField" onchange="handleField0StudentInfoMetricChange()">
                                    <option value="" disabled>Select</option>
                                    <option value="age">Age</option>
                                    <option value="socioeconomicStatus">Socioeconomic Status</option>
                                </select>
                            </div>

                            <!-- Academic Profile Fields -->
                            <div id="field0AcademicProfile" class="form-group hidden">
                                <label for="field0AcademicMetric">Metric:</label>
                                <select id="field0AcademicMetric" onchange="handleField0AcademicMetricChange()">
                                    <option value="" disabled>Select</option>
                                    <option value="GWA">GWA</option>
                                    <option value="BoardGrades">Grades in Board Subjects</option>
                                    <option value="Retakes">Back Subjects/Retakes</option>
                                    <option value="PerformanceRating">Performance Rating</option>
                                    <option value="SimExam">Simulation Exam Results</option>
                                    <option value="Attendance">Attendance in Review Classes</option>
                                    <option value="Recognition">Academic Recognition</option>
                                </select>
                            </div>

                            <!-- Program Metrics Fields -->
                            <div id="field0ProgramMetrics" class="form-group hidden">
                                <label for="field0ProgramMetric">Metric:</label>
                                <select id="field0ProgramMetric" onchange="handleField0ProgramMetricChange()">
                                    <option value="" disabled>Select</option>
                                    <option value="MockScores">Mock Board Scores</option>
                                    <option value="TakeAttempt">Number of Exam Attempts</option>
                                </select>
                            </div>

                            <!-- Dynamic sub-combobox -->
                            <div id="subMetricGroup" class="form-group hidden">
                                <label for="subMetricSelect" id="subMetricLabel"></label>
                                <select name="subMetricSelect" id="subMetricSelect" onchange="handleField0SubMetricChange()">
                                    <option value="" disabled>Select</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-buttons">                  
                    <button onclick="closeStatisticalToolModal()" class="btn-clear">Cancel</button>
                    <button onclick="generateReport()">Generate Report</button>
                </div>
            </div>
        </div>

        <!-- Bootstrap JS -->
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
        <script>
    
            function delay(ms){ return new Promise(res=>setTimeout(res,ms)); }

            // Helper to get header snapshot
            async function getHeaderSnapshot(scale = 2) {
                const header = document.querySelector('.report-header');
                if (!header) return null;
                try {
                    const canvas = await html2canvas(header, {
                        scale: scale,
                        useCORS: true,
                        allowTaint: true,
                        logging: false,
                        windowWidth: 1366,
                        width: 1366,
                        backgroundColor: '#ffffff'
                    });
                    return canvas;
                } catch (e) {
                    console.error('Header snapshot error:', e);
                    return null;
                }
            }

            // Helper to get footer snapshot
            async function getFooterSnapshot(scale = 2) {
                const footer = document.querySelector('#report footer');
                if (!footer) return null;
                try {
                    const canvas = await html2canvas(footer, {
                        scale: scale,
                        useCORS: true,
                        allowTaint: true,
                        logging: false,
                        windowWidth: 1366,
                        width: 1366,
                        backgroundColor: '#ffffff'
                    });
                    return canvas;
                } catch (e) {
                    console.error('Footer snapshot error:', e);
                    return null;
                }
            }

            // Helper to get break points from DOM elements that shouldn't be split
            function getBreakPoints(section) {
                if (!section) return [];
                
                const breakPoints = [];
                const sectionRect = section.getBoundingClientRect();
                const sectionTop = sectionRect.top + window.scrollY;
                const sectionHeight = sectionRect.height;
                
                // Find elements that shouldn't be split: tables, charts, canvas elements, images
                const nonSplittableSelectors = [
                    'table',
                    'canvas',
                    '.chart',
                    '#reportChart',
                    'img',
                    '.report-table',
                    '.generated-report table',
                    'svg',
                    '.chart-container',
                    '[class*="chart"]',
                    '[id*="chart"]'
                ];
                
                // Store element boundaries to prevent cutting through them
                const elementBoundaries = [];
                
                nonSplittableSelectors.forEach(selector => {
                    const elements = section.querySelectorAll(selector);
                    elements.forEach(el => {
                        const rect = el.getBoundingClientRect();
                        const top = rect.top + window.scrollY - sectionTop;
                        const bottom = top + rect.height;
                        
                        // Store boundaries to prevent cutting through
                        elementBoundaries.push({
                            top: Math.max(0, top),
                            bottom: Math.min(sectionHeight, bottom),
                            element: el.tagName || selector
                        });
                        
                        // Add break point before element (with margin to ensure it's fully on next page)
                        breakPoints.push({
                            position: Math.max(0, top - 30), // 30px margin before
                            type: 'before',
                            element: el.tagName || selector,
                            priority: 10 // High priority - never cut through these
                        });
                        
                        // Add break point after element (with margin)
                        breakPoints.push({
                            position: Math.min(sectionHeight, bottom + 30), // 30px margin after
                            type: 'after',
                            element: el.tagName || selector,
                            priority: 10
                        });
                    });
                });
                
                // Find natural break points: headings, divs with spacing, sections
                const headings = section.querySelectorAll('h1, h2, h3, h4, h5, h6');
                headings.forEach(heading => {
                    const rect = heading.getBoundingClientRect();
                    const top = rect.top + window.scrollY - sectionTop;
                    breakPoints.push({
                        position: Math.max(0, top - 15),
                        type: 'heading',
                        element: heading.tagName,
                        priority: 5
                    });
                });
                
                // Find divs and sections that might be good break points
                const containers = section.querySelectorAll('div[class*="section"], div[class*="container"], div[class*="box"], .generated-report > div');
                containers.forEach(container => {
                    const rect = container.getBoundingClientRect();
                    const top = rect.top + window.scrollY - sectionTop;
                    const bottom = top + rect.height;
                    
                    // Check if this container doesn't overlap with non-splittable elements
                    const overlaps = elementBoundaries.some(boundary => 
                        (top >= boundary.top && top <= boundary.bottom) ||
                        (bottom >= boundary.top && bottom <= boundary.bottom) ||
                        (top <= boundary.top && bottom >= boundary.bottom)
                    );
                    
                    if (!overlaps && rect.height > 50) { // Only use containers with some height
                        breakPoints.push({
                            position: Math.max(0, top - 10),
                            type: 'container',
                            element: 'div',
                            priority: 3
                        });
                        breakPoints.push({
                            position: Math.min(sectionHeight, bottom + 10),
                            type: 'container',
                            element: 'div',
                            priority: 3
                        });
                    }
                });
                
                // Add break points at regular intervals as fallback (low priority)
                const interval = sectionHeight / 10; // 10 break points
                for (let i = 1; i < 10; i++) {
                    const pos = i * interval;
                    // Only add if it doesn't fall within a non-splittable element
                    const inElement = elementBoundaries.some(boundary => pos >= boundary.top && pos <= boundary.bottom);
                    if (!inElement) {
                        breakPoints.push({
                            position: pos,
                            type: 'interval',
                            element: 'fallback',
                            priority: 1
                        });
                    }
                }
                
                // Sort break points by position
                breakPoints.sort((a, b) => a.position - b.position);
                
                return breakPoints;
            }

            // Helper to get content snapshot (without header/footer)
            async function getContentSnapshot(scale = 2) {
                const report = document.getElementById('report');
                const section = report?.querySelector('.section');
                if (!section) return { canvas: null, breakPoints: [], scale: scale };
                try {
                    // Get break points before snapshot (in DOM coordinates)
                    const breakPoints = getBreakPoints(section);
                    const sectionHeight = section.getBoundingClientRect().height;
                    
                    const canvas = await html2canvas(section, {
                        scale: scale,
                        useCORS: true,
                        allowTaint: true,
                        logging: false,
                        windowWidth: 1366,
                        width: 1366,
                        backgroundColor: '#ffffff'
                    });
                    
                    // Scale break points to match canvas coordinates
                    // Canvas height = sectionHeight * scale
                    const canvasScale = canvas.height / sectionHeight;
                    const scaledBreakPoints = breakPoints.map(bp => ({
                        position: bp.position * canvasScale,
                        type: bp.type,
                        element: bp.element,
                        priority: bp.priority || 1
                    }));
                    
                    return { canvas, breakPoints: scaledBreakPoints, scale: scale };
                } catch (e) {
                    console.error('Content snapshot error:', e);
                    return { canvas: null, breakPoints: [], scale: scale };
                }
            }

            // Unified snapshot function (from test.html) - kept for backward compatibility
            async function getSnapshot(scale = 2) {
                try { 
                    if (window.myChart && window.myChart.resize) window.myChart.resize(); 
                } catch (e) {}
                await delay(300); // allow chart to finish rendering
                // ensure report width is the intended desktop width during snapshot
                const report = document.getElementById('report');
                const prevWidth = report.style.width;
                report.style.width = getComputedStyle(report).width || report.style.width || (1366 + "px");
                const canvas = await html2canvas(report, {
                    scale: scale,
                    useCORS: true,
                    allowTaint: true,
                    logging: false,
                    windowWidth: 1366,
                    width: 1366,
                    backgroundColor: '#ffffff'
                });
                report.style.width = prevWidth; // restore
                return canvas;
            }

            // Helper to scale canvas with high quality using progressive multi-step downscaling
            // This preserves maximum sharpness when downscaling high-resolution images
            function scaleCanvasHighQuality(originalCanvas, targetWidth, targetHeight) {
                const originalWidth = originalCanvas.width;
                const originalHeight = originalCanvas.height;
                
                // If already at target size or smaller, no scaling needed
                if (originalWidth === targetWidth && originalHeight === targetHeight) {
                    return originalCanvas;
                }
                
                // If scaling up, use single step with high quality
                if (targetWidth >= originalWidth && targetHeight >= originalHeight) {
                    const resultCanvas = document.createElement('canvas');
                    resultCanvas.width = targetWidth;
                    resultCanvas.height = targetHeight;
                    const ctx = resultCanvas.getContext('2d');
                    ctx.imageSmoothingEnabled = true;
                    ctx.imageSmoothingQuality = 'high';
                    ctx.drawImage(originalCanvas, 0, 0, targetWidth, targetHeight);
                    return resultCanvas;
                }
                
                // For downscaling, use progressive multi-step approach for maximum quality
                // Progressive steps: 4x -> 2x -> 1x (or similar ratios)
                let currentCanvas = originalCanvas;
                let currentWidth = originalWidth;
                let currentHeight = originalHeight;
                
                // Progressive downscaling: scale down in steps of ~50% each time
                while (currentWidth > targetWidth * 1.5 || currentHeight > targetHeight * 1.5) {
                    const nextWidth = Math.max(Math.floor(currentWidth * 0.5), targetWidth);
                    const nextHeight = Math.max(Math.floor(currentHeight * 0.5), targetHeight);
                    
                    const nextCanvas = document.createElement('canvas');
                    nextCanvas.width = nextWidth;
                    nextCanvas.height = nextHeight;
                    const nextCtx = nextCanvas.getContext('2d');
                    nextCtx.imageSmoothingEnabled = true;
                    nextCtx.imageSmoothingQuality = 'high';
                    nextCtx.drawImage(currentCanvas, 0, 0, nextWidth, nextHeight);
                    
                    currentCanvas = nextCanvas;
                    currentWidth = nextWidth;
                    currentHeight = nextHeight;
                }
                
                // Final step: Scale to exact target size
                if (currentWidth !== targetWidth || currentHeight !== targetHeight) {
                    const finalCanvas = document.createElement('canvas');
                    finalCanvas.width = targetWidth;
                    finalCanvas.height = targetHeight;
                    const finalCtx = finalCanvas.getContext('2d');
                    finalCtx.imageSmoothingEnabled = true;
                    finalCtx.imageSmoothingQuality = 'high';
                    finalCtx.drawImage(currentCanvas, 0, 0, targetWidth, targetHeight);
                    return finalCanvas;
                }
                
                return currentCanvas;
            }

            // Helper to find the best break point near a target position
            function findBestBreakPoint(breakPoints, targetY, maxDistance = 100, currentY = 0) {
                if (!breakPoints || breakPoints.length === 0) return targetY;
                
                // Increase search distance if we're looking for high-priority break points
                // This helps avoid cutting through tables/graphs even if they're further away
                const highPriorityBreaks = breakPoints.filter(bp => bp.priority >= 10);
                if (highPriorityBreaks.length > 0) {
                    // For high-priority breaks (tables, graphs), search further back
                    const extendedDistance = maxDistance * 2;
                    const highPriorityNearby = highPriorityBreaks.filter(bp => 
                        bp.position >= currentY && bp.position <= targetY + extendedDistance
                    );
                    
                    if (highPriorityNearby.length > 0) {
                        // Find the best high-priority break point before target
                        const beforeHighPriority = highPriorityNearby.filter(bp => bp.position <= targetY);
                        if (beforeHighPriority.length > 0) {
                            // Prefer the one closest to target but before it
                            return Math.max(...beforeHighPriority.map(bp => bp.position));
                        }
                        // If we must go after target to avoid cutting, do it
                        const afterHighPriority = highPriorityNearby.filter(bp => bp.position > targetY);
                        if (afterHighPriority.length > 0) {
                            return Math.min(...afterHighPriority.map(bp => bp.position));
                        }
                    }
                }
                
                // Find break points near the target (within maxDistance)
                const nearbyBreaks = breakPoints.filter(bp => 
                    bp.position >= currentY && Math.abs(bp.position - targetY) <= maxDistance
                );
                
                if (nearbyBreaks.length === 0) {
                    // If no nearby breaks, look for any break point before target within extended distance
                    const extendedDistance = maxDistance * 1.5;
                    const extendedBreaks = breakPoints.filter(bp => 
                        bp.position >= currentY && bp.position <= targetY + extendedDistance
                    );
                    if (extendedBreaks.length > 0) {
                        const beforeExtended = extendedBreaks.filter(bp => bp.position <= targetY);
                        if (beforeExtended.length > 0) {
                            return Math.max(...beforeExtended.map(bp => bp.position));
                        }
                    }
                    return targetY;
                }
                
                // Sort by priority (higher is better), then by distance to target
                nearbyBreaks.sort((a, b) => {
                    if (b.priority !== a.priority) return b.priority - a.priority;
                    const distA = Math.abs(a.position - targetY);
                    const distB = Math.abs(b.position - targetY);
                    return distA - distB;
                });
                
                // Prefer break points before the target (to avoid cutting content)
                const beforeBreaks = nearbyBreaks.filter(bp => bp.position <= targetY);
                if (beforeBreaks.length > 0) {
                    // Use the highest priority break point before target, or closest if same priority
                    return beforeBreaks[0].position;
                }
                
                // If no break before, use the closest one after (but this might cut content)
                const afterBreaks = nearbyBreaks.filter(bp => bp.position > targetY);
                if (afterBreaks.length > 0) {
                    return afterBreaks[0].position;
                }
                
                return targetY;
            }

            // Helper to split content into pages with header/footer
            function splitContentIntoPages(contentCanvas, headerCanvas, footerCanvas, pageWidthPx, pageHeightPx, marginPx, breakPoints = []) {
                const pages = [];
                const contentHeight = contentCanvas.height;
                
                // Calculate scales
                const contentAreaWidth = pageWidthPx - (marginPx * 2);
                const contentScale = contentAreaWidth / contentCanvas.width;
                const headerScale = headerCanvas ? contentAreaWidth / headerCanvas.width : 1;
                const footerScale = footerCanvas ? contentAreaWidth / footerCanvas.width : 1;
                
                // Calculate actual heights after scaling
                const scaledHeaderHeight = headerCanvas ? headerCanvas.height * headerScale : 0;
                const scaledFooterHeight = footerCanvas ? footerCanvas.height * footerScale : 0;
                const gap = 10; // Small gap between header and content
                
                // Available content height per page = page height - margins - scaled header - gap - scaled footer
                const availableContentHeight = pageHeightPx - (marginPx * 2) - scaledHeaderHeight - gap - scaledFooterHeight;
                
                // Convert available height back to original content canvas scale
                const availableContentHeightInOriginalScale = availableContentHeight / contentScale;
                
                // Break points are already scaled to canvas coordinates in getContentSnapshot
                // No need to scale again here
                const scaledBreakPoints = breakPoints || [];
                
                let currentY = 0;
                while (currentY < contentHeight) {
                    // Calculate ideal next break position (in canvas coordinates)
                    const idealNextY = currentY + availableContentHeightInOriginalScale;
                    
                    // Find the best break point near the ideal position
                    // Use a larger search distance for better results (up to 50% of page height)
                    // This gives more flexibility to avoid cutting through elements
                    const searchDistance = availableContentHeightInOriginalScale * 0.5;
                    let nextY = findBestBreakPoint(scaledBreakPoints, idealNextY, searchDistance, currentY);
                    
                    // Ensure we don't go beyond content height
                    nextY = Math.min(nextY, contentHeight);
                    
                    // Ensure we make progress (at least 50% of available height or we'll be stuck)
                    const minProgress = availableContentHeightInOriginalScale * 0.5;
                    if (nextY - currentY < minProgress && currentY + minProgress < contentHeight) {
                        // If no good break point found, use the ideal position
                        nextY = Math.min(currentY + availableContentHeightInOriginalScale, contentHeight);
                    }
                    
                    // Ensure we always make some progress
                    if (nextY <= currentY) {
                        nextY = Math.min(currentY + availableContentHeightInOriginalScale, contentHeight);
                    }
                    
                    const contentSliceHeight = nextY - currentY;
                    
                    // Create a new page canvas at high resolution (4x for maximum HD quality)
                    // This ensures sharp quality even when zooming
                    const hdScale = 4;
                    const hdPageWidth = pageWidthPx * hdScale;
                    const hdPageHeight = pageHeightPx * hdScale;
                    const hdMargin = marginPx * hdScale;
                    const hdGap = gap * hdScale;
                    
                    const pageCanvas = document.createElement('canvas');
                    pageCanvas.width = hdPageWidth;
                    pageCanvas.height = hdPageHeight;
                    const ctx = pageCanvas.getContext('2d');
                    
                    // Enable high-quality rendering
                    ctx.imageSmoothingEnabled = true;
                    ctx.imageSmoothingQuality = 'high';
                    
                    // Fill white background
                    ctx.fillStyle = '#ffffff';
                    ctx.fillRect(0, 0, hdPageWidth, hdPageHeight);
                    
                    let yPos = hdMargin;
                    
                    // Scale and draw header at top using high-quality scaling
                    if (headerCanvas) {
                        const scaledHeaderWidth = headerCanvas.width * headerScale * hdScale;
                        const scaledHeaderHeight = headerCanvas.height * headerScale * hdScale;
                        const scaledHeader = scaleCanvasHighQuality(headerCanvas, scaledHeaderWidth, scaledHeaderHeight);
                        ctx.drawImage(scaledHeader, hdMargin, yPos);
                        yPos += scaledHeaderHeight + hdGap;
                    }
                    
                    // Draw content section - slice that fits in remaining space
                    // Create a temporary canvas for the content slice at full resolution
                    const sourceCanvas = document.createElement('canvas');
                    sourceCanvas.width = contentCanvas.width;
                    sourceCanvas.height = contentSliceHeight;
                    const sourceCtx = sourceCanvas.getContext('2d');
                    
                    // Copy content slice without scaling
                    sourceCtx.imageSmoothingEnabled = false; // No scaling, just copy
                    sourceCtx.drawImage(contentCanvas, 0, currentY, contentCanvas.width, contentSliceHeight, 0, 0, contentCanvas.width, contentSliceHeight);
                    
                    // Scale the slice using high-quality multi-step scaling
                    const scaledContentWidth = contentCanvas.width * contentScale * hdScale;
                    const scaledContentHeight = contentSliceHeight * contentScale * hdScale;
                    const scaledContent = scaleCanvasHighQuality(sourceCanvas, scaledContentWidth, scaledContentHeight);
                    
                    ctx.drawImage(scaledContent, hdMargin, yPos);
                    
                    // Scale and draw footer at bottom using high-quality scaling
                    if (footerCanvas) {
                        const footerY = hdPageHeight - hdMargin - (footerCanvas.height * footerScale * hdScale);
                        const scaledFooterWidth = footerCanvas.width * footerScale * hdScale;
                        const scaledFooterHeight = footerCanvas.height * footerScale * hdScale;
                        const scaledFooter = scaleCanvasHighQuality(footerCanvas, scaledFooterWidth, scaledFooterHeight);
                        ctx.drawImage(scaledFooter, hdMargin, footerY);
                    }
                    
                    // Keep the page at HD resolution - don't scale down to preserve quality
                    // The export functions will handle the scaling appropriately
                    pages.push(pageCanvas);
                    
                    currentY = nextY;
                }
                
                return pages;
            }

                
                // Open modal on page load
                window.addEventListener('load', function() {
                    openStatisticalToolModal();
                });
                
                // Function to show report wrapper and set timestamp when report is generated
                function showReportWrapper() {
                    document.getElementById('reportWrapper').classList.remove('hidden');
                    const timestamp = new Date().toLocaleString();
                    document.getElementById('generatedAt').textContent = timestamp;
                    const generatedAtDisplay = document.getElementById('generatedAtDisplay');
                    if (generatedAtDisplay) {
                        generatedAtDisplay.textContent = timestamp;
                    }
                }

                // Chart.js setup (guard if canvas exists)
                const chartCanvasEl = document.getElementById('chartCanvas');
                if (chartCanvasEl) {
                const ctx = chartCanvasEl.getContext('2d');
                window.myChart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: ['A','B','C','D','E','F','G','H'],
                    datasets: [{
                    label: 'Score',
                    data: [85,90,78,65,92,71,71,71],
                    backgroundColor: ['#4caf50','#2196f3','#ffb300','#f44336','#9c27b0','#3f51b5','#e91e63','#607d8b']
                    }]
                },
                options: {
                    maintainAspectRatio: false,
                    responsive: true,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero:true, max:100 } }
                }
                });
                }

                /* --------------------------
                   PRINT (no about:blank tab)
                   - create a hidden iframe
                   - write a printable HTML with pages that have header and footer on each page
                   - call iframe.contentWindow.print()
                   - remove iframe
                   -------------------------- */
                document.getElementById('printBtn').addEventListener('click', async () => {
                    try {
                        if (window.myChart && window.myChart.resize) window.myChart.resize();
                        await delay(300);
                        
                        // Get separate snapshots for header, footer, and content with very high scale for maximum HD quality
                        const [headerCanvas, footerCanvas, contentResult] = await Promise.all([
                            getHeaderSnapshot(6),
                            getFooterSnapshot(6),
                            getContentSnapshot(6)
                        ]);

                        const contentCanvas = contentResult?.canvas;
                        const breakPoints = contentResult?.breakPoints || [];

                        if (!contentCanvas) {
                            alert("Failed to capture report content");
                            return;
                        }

                        // Letter page dimensions: 8.5in x 11in = 816px x 1056px at 96dpi
                        // With 0.5cm margins (≈14px), content area is 788px x 1028px
                        const pageWidthPx = 816; // Letter width at 96dpi
                        const pageHeightPx = 1056; // Letter height at 96dpi
                        const marginPx = 14; // 0.5cm ≈ 14px at 96dpi

                        // Split content into pages with header and footer
                        const pages = splitContentIntoPages(contentCanvas, headerCanvas, footerCanvas, pageWidthPx, pageHeightPx, marginPx, breakPoints);

                        // Create hidden iframe
                        const iframe = document.createElement("iframe");
                        iframe.style.position = "fixed";
                        iframe.style.right = "0";
                        iframe.style.bottom = "0";
                        iframe.style.width = "0";
                        iframe.style.height = "0";
                        iframe.style.border = "0";
                        iframe.setAttribute("aria-hidden", "true");
                        document.body.appendChild(iframe);

                        const doc = iframe.contentWindow.document;
                        
                        // Build printable HTML with pages - use high quality PNG encoding
                        let pagesHTML = pages.map((page, idx) => {
                            const imgData = page.toDataURL("image/png", 1.0); // Maximum quality
                            return `<div class="page"><img src="${imgData}" alt="report page ${idx + 1}"/></div>`;
                        }).join('');

                        doc.open();
                        doc.write(`
                            <html>
                              <head>
                                <title>Print</title>
                                <style>
                                  @page { 
                                    size: Letter portrait; 
                                    margin: 0; 
                                  }
                                  html, body { 
                                    margin: 0; 
                                    padding: 0; 
                                    height: 100%; 
                                  }
                                  .page { 
                                    width: 8.5in;
                                    height: 11in;
                                    page-break-after: always;
                                    box-sizing: border-box;
                                    margin: 0;
                                    padding: 0;
                                  }
                                  .page:last-child {
                                    page-break-after: auto;
                                  }
                                  .page img { 
                                    display: block;
                                    width: 100%;
                                    height: 100%;
                                    object-fit: contain;
                                  }
                                </style>
                              </head>
                              <body>
                                ${pagesHTML}
                              </body>
                            </html>
                        `);
                        doc.close();

                        // wait for images to load inside iframe before printing
                        const printPromise = new Promise((resolve) => {
                            const imgs = doc.querySelectorAll("img");
                            if (imgs.length === 0) { resolve(); return; }
                            let loaded = 0;
                            const checkComplete = () => {
                                loaded++;
                                if (loaded === imgs.length) resolve();
                            };
                            imgs.forEach(img => {
                                if (img.complete) checkComplete();
                                else {
                                    img.onload = checkComplete;
                                    img.onerror = checkComplete;
                                }
                            });
                        });

                        await printPromise;

                        // call print on the iframe window — avoids opening a blank tab
                        iframe.contentWindow.focus();
                        iframe.contentWindow.print();

                        // Give the browser a moment, then remove the iframe to clean up
                        setTimeout(() => {
                            try { document.body.removeChild(iframe); } catch (e) {}
                        }, 500);
                    } catch (err) {
                        console.error("Print snapshot error:", err);
                        alert("Print failed — check console.");
                    }
                });

            // Also stabilize onbeforeprint: match test.html (just ensure chart is laid out)
            window.onbeforeprint = async () => {
            try {
                if (window.myChart && window.myChart.resize) window.myChart.resize();
                await delay(300);
            } catch (e) {
                console.error('beforeprint error:', e);
            }
            };

            window.onafterprint = () => {
            try { if (window.myChart && window.myChart.resize) window.myChart.resize(); } catch (e) {}
            };


                /* --------------------------
                   PDF export with header/footer on each page
                   -------------------------- */
                const exportPdfBtn = document.getElementById('exportPdfBtn');
                if (exportPdfBtn) {
                    exportPdfBtn.addEventListener('click', async () => {
                    try {
                        if (window.myChart && window.myChart.resize) window.myChart.resize();
                        await delay(300);
                        
                        // Get separate snapshots for header, footer, and content with very high scale for maximum HD quality
                        const [headerCanvas, footerCanvas, contentCanvas] = await Promise.all([
                            getHeaderSnapshot(6),
                            getFooterSnapshot(6),
                            getContentSnapshot(6)
                        ]);

                        if (!contentCanvas) {
                            alert("Failed to capture report content");
                            return;
                        }

                        const { jsPDF } = window.jspdf;
                        const pdf = new jsPDF({ unit: "pt", format: "letter", orientation: "portrait" });

                        const pageWidth = pdf.internal.pageSize.getWidth(); // 612pt (8.5in)
                        const pageHeight = pdf.internal.pageSize.getHeight(); // 792pt (11in)
                        
                        // 0.5cm margins: 0.5cm = 0.19685 inches = 14.17 points (at 72 dpi)
                        const marginPt = 14.17;
                        const marginPx = 14; // For pixel calculations at 96dpi
                        
                        // Convert to pixels for page splitting (at 96dpi)
                        const pageWidthPx = 816; // 8.5in at 96dpi
                        const pageHeightPx = 1056; // 11in at 96dpi

                        // Split content into pages with header and footer
                        const pages = splitContentIntoPages(contentCanvas, headerCanvas, footerCanvas, pageWidthPx, pageHeightPx, marginPx);

                        // Add each page to PDF - pages are at 4x resolution, display at 1x for HD quality
                        pages.forEach((page, idx) => {
                            if (idx > 0) {
                                pdf.addPage();
                            }
                            const imgData = page.toDataURL("image/png", 1.0); // Maximum quality PNG
                            // Add image at full resolution but display at page size - this preserves HD quality
                            pdf.addImage(imgData, "PNG", 0, 0, pageWidth, pageHeight, undefined, 'FAST', 0);
                        });

                        pdf.save("report.pdf");
                    } catch (err) {
                        console.error("PDF export error:", err);
                        alert("Export to PDF failed — check console.");
                    }
                    });
                }

                /* --------------------------
                   WORD export with header/footer on each page
                   - Split content into pages with header and footer on each page
                   - Each page fits letter size (8.5in x 11in)
                   -------------------------- */
                const exportWordBtn = document.getElementById('exportWordBtn');
                if (exportWordBtn) {
                    exportWordBtn.addEventListener('click', async () => {
                    try {
                        if (window.myChart && window.myChart.resize) window.myChart.resize();
                        await delay(300);
                        
                        // Get separate snapshots for header, footer, and content with very high scale for maximum quality
                        // Using scale 6 for Word export to ensure HD quality even when zooming
                        const [headerCanvas, footerCanvas, contentResult] = await Promise.all([
                            getHeaderSnapshot(6),
                            getFooterSnapshot(6),
                            getContentSnapshot(6)
                        ]);

                        const contentCanvas = contentResult?.canvas;
                        const breakPoints = contentResult?.breakPoints || [];

                        if (!contentCanvas) {
                            alert("Failed to capture report content");
                            return;
                        }

                        // Letter page dimensions at 96dpi
                        const pageWidthPx = 816; // 8.5in at 96dpi
                        const pageHeightPx = 1056; // 11in at 96dpi
                        const marginPx = 14; // 0.5cm ≈ 14px at 96dpi

                        // Split content into pages with header and footer
                        const pages = splitContentIntoPages(contentCanvas, headerCanvas, footerCanvas, pageWidthPx, pageHeightPx, marginPx, breakPoints);

                        // Scale pages down to correct size for Word export using high-quality scaling
                        // Pages are at 4x resolution (hdScale=4), need to scale to 1x for proper fit
                        const scaledPages = pages.map(page => {
                            return scaleCanvasHighQuality(page, pageWidthPx, pageHeightPx);
                        });

                        // Build pages HTML - use high quality PNG encoding
                        const pagesHTML = scaledPages.map((page, idx) => {
                            const imgData = page.toDataURL("image/png", 1.0); // Maximum quality
                            return `<div class="word-page"><img src="${imgData}" alt="report page ${idx + 1}" /></div>`;
                        }).join('');

                        // Build an HTML wrapper with custom margins: top: 0.5cm, bottom: 0.5cm, left: 0.5cm, right: 0.5cm
                        // Convert cm to twips: 1cm = 567 twips (Word's measurement unit)
                        // top: 0.5cm = 284 twips, bottom: 0.5cm = 284 twips, left: 0.5cm = 284 twips, right: 0.5cm = 284 twips
                        const htmlContent = `
<html xmlns:o='urn:schemas-microsoft-com:office:office'
      xmlns:w='urn:schemas-microsoft-com:office:word'
      xmlns='http://www.w3.org/TR/REC-html40'>
<head><meta charset="utf-8"><title>Report</title>
<meta name="ProgId" content="Word.Document">
<!--[if gte mso 9]>
<xml>
  <w:WordDocument>
    <w:View>Print</w:View>
    <w:Zoom>100</w:Zoom>
    <w:DoNotOptimizeForBrowser/>
  </w:WordDocument>
  <w:LatentStyles DefLockedState="false" DefUnhideWhenUsed="false" DefSemiHidden="false" DefQFormat="false" DefPriority="99" LatentStyleCount="376">
  </w:LatentStyles>
</xml>
<![endif]-->
<!--[if gte mso 9]><xml>
  <w:WordDocument>
    <w:View>Print</w:View>
    <w:Zoom>100</w:Zoom>
  </w:WordDocument>
</xml><![endif]-->
<style>
  @page {
    margin-top: 0.5cm;
    margin-bottom: 0.5cm;
    margin-left: 0.5cm;
    margin-right: 0.5cm;
    size: 8.5in 11in;
    mso-page-border-surround-header: no;
    mso-page-border-surround-footer: no;
  }
  /* Custom margins: top: 0.5cm, bottom: 0.5cm, left: 0.5cm, right: 0.5cm */
  .word-page {
    page-break-after: always;
    margin-bottom: 0;
    width: 8.5in;
    height: 11in;
    box-sizing: border-box;
  }
  .word-page:last-child {
    page-break-after: auto;
  }
  .word-page img {
    width: 8.5in;
    height: 11in;
    display: block;
    margin: 0;
    padding: 0;
  }
  body { 
    margin:0 !important; 
    padding:0 !important; 
  }
  html { 
    margin:0 !important; 
    padding:0 !important; 
  }
  /* Additional Word-specific: Ensure no extra spacing */
  p, div { margin: 0; padding: 0; }
  @page Section1 {
    size: 8.5in 11in;
    margin: 0.5cm 0.5cm 0.5cm 0.5cm;
    mso-header-margin: 0cm;
    mso-footer-margin: 0cm;
    mso-paper-source: 0;
  }
  div.Section1 {
    page: Section1;
  }
</style>
<!--[if gte mso 9]>
<style>
  /* Section formatting */
  table {
    mso-displayed-decimal-separator: "\\.";
    mso-displayed-thousand-separator: "\\,";
  }
</style>
<![endif]-->
<body>
<div class=Section1>
  ${pagesHTML}
<!--[if gte mso 9]><xml>
  <w:sectPr>
    <w:pgSz w:w="12240" w:h="15840" w:orient="portrait"/>
    <w:pgMar w:top="284" w:right="284" w:bottom="284" w:left="284" w:header="0" w:footer="0" w:gutter="0"/>
    <w:cols w:space="720"/>
    <w:docGrid w:line-pitch="360"/>
  </w:sectPr>
</xml><![endif]-->
</div>
</body>
</html>`;

                        // Create a blob and trigger download as .doc
                        const blob = new Blob(['\ufeff', htmlContent], { type: 'application/msword' });
                        const url = URL.createObjectURL(blob);
                        const a = document.createElement("a");
                        a.href = url;
                        a.download = "report.doc";
                        document.body.appendChild(a);
                        a.click();
                        document.body.removeChild(a);
                        URL.revokeObjectURL(url);
                    } catch (err) {
                        console.error("Word export error:", err);
                        alert("Export to Word failed — check console.");
                    }
                    });
                }

                // Add event listeners for dropdown export buttons
                const exportPdfDropdownBtn = document.getElementById('exportPdfDropdownBtn');
                if (exportPdfDropdownBtn) {
                    exportPdfDropdownBtn.addEventListener('click', async () => {
                    try {
                        if (window.myChart && window.myChart.resize) window.myChart.resize();
                        await delay(300);
                        
                        // Get separate snapshots for header, footer, and content with very high scale for maximum HD quality
                        const [headerCanvas, footerCanvas, contentCanvas] = await Promise.all([
                            getHeaderSnapshot(6),
                            getFooterSnapshot(6),
                            getContentSnapshot(6)
                        ]);

                        if (!contentCanvas) {
                            alert("Failed to capture report content");
                            return;
                        }

                        const { jsPDF } = window.jspdf;
                        const pdf = new jsPDF({ unit: "pt", format: "letter", orientation: "portrait" });

                        const pageWidth = pdf.internal.pageSize.getWidth(); // 612pt (8.5in)
                        const pageHeight = pdf.internal.pageSize.getHeight(); // 792pt (11in)
                        
                        // 0.5cm margins: 0.5cm = 0.19685 inches = 14.17 points (at 72 dpi)
                        const marginPt = 14.17;
                        const marginPx = 14; // For pixel calculations at 96dpi
                        
                        // Convert to pixels for page splitting (at 96dpi)
                        const pageWidthPx = 816; // 8.5in at 96dpi
                        const pageHeightPx = 1056; // 11in at 96dpi

                        // Split content into pages with header and footer
                        const pages = splitContentIntoPages(contentCanvas, headerCanvas, footerCanvas, pageWidthPx, pageHeightPx, marginPx);

                        // Add each page to PDF - pages are at 4x resolution, display at 1x for HD quality
                        pages.forEach((page, idx) => {
                            if (idx > 0) {
                                pdf.addPage();
                            }
                            const imgData = page.toDataURL("image/png", 1.0); // Maximum quality PNG
                            // Add image at full resolution but display at page size - this preserves HD quality
                            pdf.addImage(imgData, "PNG", 0, 0, pageWidth, pageHeight, undefined, 'FAST', 0);
                        });

                        pdf.save("report.pdf");
                    } catch (err) {
                        console.error("PDF export error:", err);
                        alert("Export to PDF failed — check console.");
                    }
                    });
                }

                const exportWordDropdownBtn = document.getElementById('exportWordDropdownBtn');
                if (exportWordDropdownBtn) {
                    exportWordDropdownBtn.addEventListener('click', async () => {
                    try {
                        if (window.myChart && window.myChart.resize) window.myChart.resize();
                        await delay(300);
                        
                        // Get separate snapshots for header, footer, and content with very high scale for maximum quality
                        // Using scale 6 for Word export to ensure HD quality even when zooming
                        const [headerCanvas, footerCanvas, contentResult] = await Promise.all([
                            getHeaderSnapshot(6),
                            getFooterSnapshot(6),
                            getContentSnapshot(6)
                        ]);

                        const contentCanvas = contentResult?.canvas;
                        const breakPoints = contentResult?.breakPoints || [];

                        if (!contentCanvas) {
                            alert("Failed to capture report content");
                            return;
                        }

                        // Letter page dimensions at 96dpi
                        const pageWidthPx = 816; // 8.5in at 96dpi
                        const pageHeightPx = 1056; // 11in at 96dpi
                        const marginPx = 14; // 0.5cm ≈ 14px at 96dpi

                        // Split content into pages with header and footer
                        const pages = splitContentIntoPages(contentCanvas, headerCanvas, footerCanvas, pageWidthPx, pageHeightPx, marginPx, breakPoints);

                        // Scale pages down to correct size for Word export using high-quality scaling
                        // Pages are at 4x resolution (hdScale=4), need to scale to 1x for proper fit
                        const scaledPages = pages.map(page => {
                            return scaleCanvasHighQuality(page, pageWidthPx, pageHeightPx);
                        });

                        // Build pages HTML - use high quality PNG encoding
                        const pagesHTML = scaledPages.map((page, idx) => {
                            const imgData = page.toDataURL("image/png", 1.0); // Maximum quality
                            return `<div class="word-page"><img src="${imgData}" alt="report page ${idx + 1}" /></div>`;
                        }).join('');

                        // Build an HTML wrapper with custom margins: top: 0.5cm, bottom: 0.5cm, left: 0.5cm, right: 0.5cm
                        // Convert cm to twips: 1cm = 567 twips (Word's measurement unit)
                        // top: 0.5cm = 284 twips, bottom: 0.5cm = 284 twips, left: 0.5cm = 284 twips, right: 0.5cm = 284 twips
                        const htmlContent = `
<html xmlns:o='urn:schemas-microsoft-com:office:office'
      xmlns:w='urn:schemas-microsoft-com:office:word'
      xmlns='http://www.w3.org/TR/REC-html40'>
<head><meta charset="utf-8"><title>Report</title>
<meta name="ProgId" content="Word.Document">
<!--[if gte mso 9]>
<xml>
  <w:WordDocument>
    <w:View>Print</w:View>
    <w:Zoom>100</w:Zoom>
    <w:DoNotOptimizeForBrowser/>
  </w:WordDocument>
  <w:LatentStyles DefLockedState="false" DefUnhideWhenUsed="false" DefSemiHidden="false" DefQFormat="false" DefPriority="99" LatentStyleCount="376">
  </w:LatentStyles>
</xml>
<![endif]-->
<!--[if gte mso 9]><xml>
  <w:WordDocument>
    <w:View>Print</w:View>
    <w:Zoom>100</w:Zoom>
  </w:WordDocument>
</xml><![endif]-->
<style>
  @page {
    margin-top: 0.5cm;
    margin-bottom: 0.5cm;
    margin-left: 0.5cm;
    margin-right: 0.5cm;
    size: 8.5in 11in;
    mso-page-border-surround-header: no;
    mso-page-border-surround-footer: no;
  }
  /* Custom margins: top: 0.5cm, bottom: 0.5cm, left: 0.5cm, right: 0.5cm */
  .word-page {
    page-break-after: always;
    margin-bottom: 0;
    width: 8.5in;
    height: 11in;
    box-sizing: border-box;
  }
  .word-page:last-child {
    page-break-after: auto;
  }
  .word-page img {
    width: 8.5in;
    height: 11in;
    display: block;
    margin: 0;
    padding: 0;
  }
  body { 
    margin:0 !important; 
    padding:0 !important; 
  }
  html { 
    margin:0 !important; 
    padding:0 !important; 
  }
  /* Additional Word-specific: Ensure no extra spacing */
  p, div { margin: 0; padding: 0; }
  @page Section1 {
    size: 8.5in 11in;
    margin: 0.5cm 0.5cm 0.5cm 0.5cm;
    mso-header-margin: 0cm;
    mso-footer-margin: 0cm;
    mso-paper-source: 0;
  }
  div.Section1 {
    page: Section1;
  }
</style>
<!--[if gte mso 9]>
<style>
  /* Section formatting */
  table {
    mso-displayed-decimal-separator: "\\.";
    mso-displayed-thousand-separator: "\\,";
  }
</style>
<![endif]-->
<body>
<div class=Section1>
  ${pagesHTML}
<!--[if gte mso 9]><xml>
  <w:sectPr>
    <w:pgSz w:w="12240" w:h="15840" w:orient="portrait"/>
    <w:pgMar w:top="284" w:right="284" w:bottom="284" w:left="284" w:header="0" w:footer="0" w:gutter="0"/>
    <w:cols w:space="720"/>
    <w:docGrid w:line-pitch="360"/>
  </w:sectPr>
</xml><![endif]-->
</div>
</body>
</html>`;

                        // Create a blob and trigger download as .doc
                        const blob = new Blob(['\ufeff', htmlContent], { type: 'application/msword' });
                        const url = URL.createObjectURL(blob);
                        const a = document.createElement("a");
                        a.href = url;
                        a.download = "report.doc";
                        document.body.appendChild(a);
                        a.click();
                        document.body.removeChild(a);
                        URL.revokeObjectURL(url);
                    } catch (err) {
                        console.error("Word export error:", err);
                        alert("Export to Word failed — check console.");
                    }
                    });
                }

                window.onbeforeprint = () => { try { if (window.myChart && window.myChart.resize) window.myChart.resize(); } catch(e){} };
                window.onafterprint = () => { try { if (window.myChart && window.myChart.resize) window.myChart.resize(); } catch(e){} };
        </script>
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
        <script src="core/logout_inform.js"></script>
        <script src="core/get_pending_count.js"></script>
        <script src="core/session_warning.js"></script>
        <script src="modules/generate_report/js/generate_report_programs.js">
        </script>
        <script>
            window.userSession = {
            level: <?php echo json_encode($_SESSION['level'] ?? ''); ?>,
            college: <?php echo json_encode($_SESSION['college'] ?? ''); ?>,
            program: <?php echo json_encode($_SESSION['program'] ?? ''); ?>,
            filter_college: <?php echo json_encode($_SESSION['filter_college'] ?? ''); ?>,
            filter_program: <?php echo json_encode($_SESSION['program'] ?? ''); ?>,
            filter_year_batch: <?php echo json_encode($_SESSION['filter_year_batch'] ?? ''); ?>,
            filter_board_batch: <?php echo json_encode($_SESSION['filter_board_batch'] ?? ''); ?>
            };
        document.getElementById("field0Category").value = "";
        document.getElementById("subMetricSelect").value = "";
        document.getElementById("field0StudentField").value = "";
        document.getElementById("field0AcademicMetric").value = "";
        document.getElementById("field0ProgramMetric").value = "";
    </script>
    </body>
</html>