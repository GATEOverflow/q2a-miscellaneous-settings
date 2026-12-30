<?php
if (!defined('QA_VERSION')) {
	header('Location: ../../');
	exit;
}

class qa_username_change_history
{
	const PAGE_SIZE = 25;

	public function match_request($request)
	{
		return $request === 'username-change-history';
	}
    private function decode_params($params)
    {
        if (empty($params)) {
            return array();
        }

        $result = array();

        foreach (explode("\t", $params) as $item) {
            $parts = explode('=', $item, 2);

            if (count($parts) === 2) {
                $result[$parts[0]] = $parts[1];
            }
        }

        return $result;
    }

	public function process_request($request)
	{
		$qa_content = qa_content_prepare();
		$qa_content['title'] = 'Username change history';

		if (qa_get_logged_in_level() < QA_USER_LEVEL_ADMIN) {
			$qa_content['error'] = 'This page is available to administrators only.';
			return $qa_content;
		}

		$search = trim((string)qa_get('q'));
		$page = max(1, (int)qa_get('page'));
		$offset = ($page - 1) * self::PAGE_SIZE;
		$where = 'event=$';
		$like = '';
		$args = array('u_handle_change');

		if ($search !== '') {
			$where .= ' AND (handle LIKE $ OR params LIKE $)';
			$like = '%' . $search . '%';
			$args[] = $like;
			$args[] = $like;
		}

		$count_query = call_user_func_array('qa_db_query_sub', array_merge(
			array('SELECT COUNT(*) FROM ^eventlog WHERE ' . $where),
			$args
		));
		$total = (int)qa_db_read_one_value($count_query);

		$user_count_query = call_user_func_array('qa_db_query_sub', array_merge(
			array('SELECT COUNT(DISTINCT userid) FROM ^eventlog WHERE ' . $where),
			$args
		));
		$unique_users = (int)qa_db_read_one_value($user_count_query);

		$rows_query = call_user_func_array('qa_db_query_sub', array_merge(
			array(
				'SELECT e.datetime, e.userid, e.handle, e.params, u.handle AS current_handle '
				. 'FROM ^eventlog AS e LEFT JOIN ^users AS u ON u.userid=e.userid '
				. 'WHERE e.event=$' . ($search !== '' ? ' AND (e.handle LIKE $ OR e.params LIKE $)' : '')
				. ' ORDER BY e.datetime DESC LIMIT #,#',
				'u_handle_change',
			),
			$search !== '' ? array($like, $like, $offset, self::PAGE_SIZE) : array($offset, self::PAGE_SIZE)
		));
		$rows = qa_db_read_all_assoc($rows_query);

		$last_page = max(1, (int)ceil($total / self::PAGE_SIZE));
		if ($page > $last_page) {
			$page = $last_page;
		}

		$html = $this->styles();
		$html .= '<section class="muh-page">';
		$html .= '<div class="muh-stats">'
			. $this->stat_card('Total changes', number_format($total), 'Recorded username updates', '↗')
			. $this->stat_card('Members affected', number_format($unique_users), 'Unique accounts in these results', '◎')
			. $this->stat_card('Showing', $total ? number_format(min(self::PAGE_SIZE, max(0, $total - (($page - 1) * self::PAGE_SIZE)))) : '0', 'Changes on this page', '≡')
			. '</div>';

		$html .= '<div class="muh-panel"><form class="muh-search" method="get" action="' . qa_path_html('username-change-history') . '">'
			. '<label for="muh-search">Search history</label><div class="muh-search-row">'
			. '<input id="muh-search" type="search" name="q" value="' . qa_html($search) . '" placeholder="Search usernames or event details">'
			. '<button type="submit">Search</button>'
			. ($search !== '' ? '<a class="muh-clear" href="' . qa_path_html('username-change-history') . '">Clear</a>' : '')
			. '</div><p>Searches the recorded username and event details.</p></form>';

		$html .= '<div class="muh-table-wrap"><table class="muh-table"><thead><tr>'
			. '<th>Member</th><th>Username change</th><th>Date and time</th>'
			. '</tr></thead><tbody>';

		if (empty($rows)) {
			$html .= '<tr><td class="muh-empty" colspan="4"><span>⌕</span><strong>No username changes found</strong>'
				. '<small>Try another search, or check back after a username has been changed.</small></td></tr>';
		} else {
			foreach ($rows as $row) {
				$params = $this->decode_params($row['params']);
				$old_handle = isset($params['old_handle']) ? (string)$params['old_handle'] : '';
				$new_handle = isset($params['new_handle']) ? (string)$params['new_handle'] : (string)$row['handle'];
				$member = !empty($row['current_handle']) ? $row['current_handle'] : $row['handle'];
				$timestamp = is_numeric($row['datetime']) ? (int)$row['datetime'] : strtotime($row['datetime']);
				$time_text = $timestamp ? date('M j, Y · g:i A', $timestamp) : (string)$row['datetime'];
				$account_url = qa_path_html('user/' . rawurlencode($member));

				$html .= '<tr><td><a class="muh-member" href="' . $account_url . '"><span class="muh-avatar">'
					. qa_html(strtoupper(substr($member, 0, 1))) . '</span><span>' . qa_html($member)
					. '<small>Member #' . (int)$row['userid'] . '</small></span></a></td>';
				$html .= '<td><div class="muh-change"><span class="muh-old">' . qa_html($old_handle !== '' ? $old_handle : 'Unknown')
					. '</span><span class="muh-arrow" aria-label="changed to">→</span><span class="muh-new">' . qa_html($new_handle)
					. '</span></div></td>';
				$html .= '<td><span class="muh-date">' . qa_html($time_text) . '</span>'
					. '<small class="muh-relative">' . ($timestamp ? qa_html($this->relative_time($timestamp)) : '') . '</small></td>';
			}
		}

		$html .= '</tbody></table></div>';
		$html .= '<footer class="muh-table-footer"><span>' . ($total ? 'Showing ' . number_format(($page - 1) * self::PAGE_SIZE + 1)
			. '–' . number_format(min($page * self::PAGE_SIZE, $total)) . ' of ' . number_format($total) . ' changes' : 'No results')
			. '</span>' . $this->pagination($page, $last_page, $search) . '</footer></div></section>';

		$qa_content['custom'] = $html;
		return $qa_content;
	}



	private function relative_time($timestamp)
	{
		$seconds = max(0, time() - $timestamp);
		if ($seconds < 60) return 'Just now';
		if ($seconds < 3600) return floor($seconds / 60) . ' min ago';
		if ($seconds < 86400) return floor($seconds / 3600) . ' hr ago';
		if ($seconds < 604800) return floor($seconds / 86400) . ' days ago';
		return floor($seconds / 604800) . ' weeks ago';
	}

	private function pagination($page, $last_page, $search)
	{
		if ($last_page <= 1) return '';

		$html = '<nav class="muh-pagination" aria-label="History pages">';
		$start = max(1, $page - 2);
		$end = min($last_page, $page + 2);
		if ($page > 1) {
			$html .= '<a href="' . $this->page_url($page - 1, $search) . '" aria-label="Previous page">‹</a>';
		}
		for ($number = $start; $number <= $end; $number++) {
			$html .= '<a' . ($number === $page ? ' class="is-current" aria-current="page"' : '')
				. ' href="' . $this->page_url($number, $search) . '">' . $number . '</a>';
		}
		if ($page < $last_page) {
			$html .= '<a href="' . $this->page_url($page + 1, $search) . '" aria-label="Next page">›</a>';
		}
		return $html . '</nav>';
	}

	private function page_url($page, $search)
	{
		$params = array('page' => $page);
		if ($search !== '') $params['q'] = $search;
		return qa_path_html('username-change-history', $params);
	}

	private function stat_card($label, $value, $hint, $icon)
	{
		return '<div class="muh-stat"><span class="muh-stat-icon">' . $icon . '</span><div><span class="muh-stat-label">'
			. qa_html($label) . '</span><strong>' . qa_html($value) . '</strong><small>' . qa_html($hint) . '</small></div></div>';
	}

	private function styles()
	{
		return '<style>
		.muh-page{--muh-ink:#17243a;--muh-muted:#758198;--muh-line:#e8edf4;--muh-blue:#4169e1;--muh-bg:#f6f8fc;color:var(--muh-ink);font-family:Inter,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;padding:8px 0 32px}
		.muh-page *{box-sizing:border-box}.muh-hero{display:flex;justify-content:space-between;align-items:center;padding:30px 34px;border-radius:20px;background:linear-gradient(120deg,#172e62,#4169e1 70%,#728df0);color:#fff;box-shadow:0 12px 30px #4169e126}
		.muh-eyebrow{font-size:11px;letter-spacing:1.5px;font-weight:800;opacity:.72}.muh-hero h1{font-size:30px;line-height:1.2;margin:8px 0}.muh-hero p{margin:0;color:#e3eaff}.muh-hero-icon{width:62px;height:62px;border:1px solid #ffffff50;border-radius:18px;display:grid;place-items:center;font-size:35px;background:#ffffff16}
		.muh-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;margin:20px 0}.muh-stat{display:flex;gap:14px;align-items:flex-start;background:#fff;border:1px solid var(--muh-line);border-radius:16px;padding:20px;box-shadow:0 4px 16px #17243a08}.muh-stat-icon{width:40px;height:40px;display:grid;place-items:center;border-radius:12px;background:#edf2ff;color:var(--muh-blue);font-size:21px}.muh-stat-label,.muh-stat small{display:block;color:var(--muh-muted);font-size:12px}.muh-stat strong{display:block;font-size:25px;line-height:1.35}.muh-stat small{margin-top:3px}
		.muh-panel{background:#fff;border:1px solid var(--muh-line);border-radius:18px;overflow:hidden;box-shadow:0 5px 20px #17243a08}.muh-search{padding:20px 24px;border-bottom:1px solid var(--muh-line)}.muh-search label{display:block;font-size:13px;font-weight:700;margin-bottom:9px}.muh-search-row{display:flex;gap:10px}.muh-search input{flex:1;min-width:0;border:1px solid #dfe5ef;border-radius:10px;padding:11px 14px;font:inherit;outline:none}.muh-search input:focus{border-color:var(--muh-blue);box-shadow:0 0 0 3px #4169e11c}.muh-search button{border:0;border-radius:10px;padding:0 21px;background:var(--muh-blue);color:#fff;font-weight:700;cursor:pointer}.muh-clear{align-self:center;color:var(--muh-muted);text-decoration:none;font-size:13px;padding:8px}.muh-search p{font-size:12px;color:var(--muh-muted);margin:7px 0 0}
		.muh-table-wrap{overflow-x:auto}.muh-table{width:100%;border-collapse:collapse;min-width:700px}.muh-table th{text-align:left;padding:13px 22px;background:#fafbfe;color:#7a869b;font-size:10px;letter-spacing:.8px;text-transform:uppercase;font-weight:800}.muh-table td{padding:15px 22px;border-top:1px solid #eff2f7;vertical-align:middle}.muh-table tbody tr:hover{background:#fbfcff}.muh-member{display:flex;align-items:center;gap:10px;text-decoration:none;color:var(--muh-ink);font-weight:700}.muh-avatar{width:35px;height:35px;border-radius:50%;display:grid;place-items:center;background:linear-gradient(135deg,#dce6ff,#f0e5ff);color:#4b61b6;font-size:14px}.muh-member small,.muh-table td small{display:block;color:var(--muh-muted);font-weight:400;font-size:11px;margin-top:3px}.muh-change{display:flex;align-items:center;gap:9px;white-space:nowrap}.muh-old{color:#8a94a6;text-decoration:line-through}.muh-arrow{color:#9aa5b7}.muh-new{display:inline-block;background:#eef8f3;color:#23784c;border-radius:7px;padding:5px 9px;font-weight:700}.muh-date{font-size:13px;font-weight:600;white-space:nowrap}.muh-badge{display:inline-block;background:#f0f3ff;color:#4a60bd;border-radius:20px;padding:6px 10px;font-size:11px;font-weight:700;white-space:nowrap}.muh-empty{text-align:center;padding:55px 20px!important;color:var(--muh-muted)}.muh-empty span{display:block;font-size:27px;margin-bottom:8px}.muh-empty strong{display:block;color:var(--muh-ink)}.muh-empty small{margin-top:5px!important}.muh-table-footer{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:14px 22px;border-top:1px solid var(--muh-line);color:var(--muh-muted);font-size:12px}.muh-pagination{display:flex;gap:5px}.muh-pagination a{min-width:30px;height:30px;display:grid;place-items:center;border:1px solid var(--muh-line);border-radius:8px;color:#526078;text-decoration:none}.muh-pagination a.is-current{background:var(--muh-blue);border-color:var(--muh-blue);color:#fff}
		@media(max-width:700px){.muh-hero{padding:23px;border-radius:15px}.muh-hero h1{font-size:25px}.muh-hero-icon{width:48px;height:48px}.muh-stats{grid-template-columns:1fr;gap:10px}.muh-stat{padding:15px}.muh-search{padding:17px}.muh-table-footer{align-items:flex-start;flex-direction:column}.muh-search-row{flex-wrap:wrap}.muh-search button{min-height:42px}}
		</style>';
	}
}