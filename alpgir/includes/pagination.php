<?php
function pagination($current_page, $total_pages, $url_pattern) {
    if ($total_pages <= 1) {
        return '';
    }
    
    $html = '<div class="pagination"><ul>';
    
    if ($current_page > 1) {
        $prev_url = str_replace('{page}', $current_page - 1, $url_pattern);
        $html .= '<li><a href="' . $prev_url . '"><i class="fas fa-chevron-right"></i></a></li>';
    }
    
    $start = max(1, $current_page - 2);
    $end = min($total_pages, $current_page + 2);
    
    if ($start > 1) {
        $first_url = str_replace('{page}', 1, $url_pattern);
        $html .= '<li><a href="' . $first_url . '">1</a></li>';
        if ($start > 2) {
            $html .= '<li><span>...</span></li>';
        }
    }
    
    for ($i = $start; $i <= $end; $i++) {
        $page_url = str_replace('{page}', $i, $url_pattern);
        $active_class = ($i == $current_page) ? ' class="active"' : '';
        $html .= '<li><a' . $active_class . ' href="' . $page_url . '">' . $i . '</a></li>';
    }
    
    if ($end < $total_pages) {
        if ($end < $total_pages - 1) {
            $html .= '<li><span>...</span></li>';
        }
        $last_url = str_replace('{page}', $total_pages, $url_pattern);
        $html .= '<li><a href="' . $last_url . '">' . $total_pages . '</a></li>';
    }
    
    if ($current_page < $total_pages) {
        $next_url = str_replace('{page}', $current_page + 1, $url_pattern);
        $html .= '<li><a href="' . $next_url . '"><i class="fas fa-chevron-left"></i></a></li>';
    }
    
    $html .= '</ul></div>';
    
    return $html;
}