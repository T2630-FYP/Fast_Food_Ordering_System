<?php

require_once(__DIR__."/admin_auth.php");

// Shared decorative icons keep the navigation and overview cards consistent.
if(!function_exists("easyorder_admin_icon"))
{
	function easyorder_admin_icon($name)
	{
		$icons = array(
			"dashboard"=>'<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="11" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="18" width="7" height="3" rx="1"/>',
			"orders"=>'<path d="M6 3 4 5v16l3-2 2 2 3-2 3 2 2-2 3 2V5l-2-2-2 2-2-2-2 2-2-2-2 2-2-2Z"/><path d="M8 9h8M8 13h8"/>',
			"paid"=>'<circle cx="12" cy="12" r="9"/><path d="m7.5 12 3 3 6-6"/>',
			"pending"=>'<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/>',
			"products"=>'<path d="M4 10a8 7 0 0 1 16 0H4ZM3 13h18M4 16h16v2a3 3 0 0 1-3 3H7a3 3 0 0 1-3-3v-2Z"/><path d="M9 6h.01M15 6h.01"/>',
			"categories"=>'<path d="m12 3 9 5-9 5-9-5 9-5ZM3 12l9 5 9-5M3 16l9 5 9-5"/>',
			"customers"=>'<circle cx="9" cy="8" r="3"/><path d="M3 21v-2a6 6 0 0 1 12 0v2M16 5a3 3 0 0 1 0 6M18 15a5 5 0 0 1 3 4v2"/>',
			"profile"=>'<circle cx="12" cy="8" r="4"/><path d="M5 21v-2a7 7 0 0 1 14 0v2"/>',
			"staff"=>'<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="M6 17v-1a3 3 0 0 1 6 0v1M16 8h2M16 12h2M16 16h2"/>',
			"rewards"=>'<rect x="3" y="8" width="18" height="4" rx="1"/><path d="M5 12v9h14v-9M12 8v13M12 8H7.5A2.5 2.5 0 1 1 10 5.5L12 8Zm0 0h4.5A2.5 2.5 0 1 0 14 5.5L12 8Z"/>',
			"reports"=>'<path d="M4 3v18h17M8 17v-5M13 17V7M18 17v-8"/>',
			"units"=>'<path d="m12 3 9 5v8l-9 5-9-5V8l9-5ZM3 8l9 5 9-5M12 13v8M7.5 5.5l9 5"/>',
			"tax"=>'<text x="18" y="16" text-anchor="middle" font-family="Arial,sans-serif" font-size="13" font-weight="700" fill="currentColor" stroke="none">SST</text>',
			"revenue"=>'<rect x="1.6" y="3.7" width="34.8" height="18" rx="2.2"/><path d="M5.3 8h4M28.5 17h4"/><circle cx="19" cy="12.7" r="7"/><path d="M20.9 9.8c-.5-.8-2.9-1.1-3.8 0-.8 1.1.3 2 1.9 2.4 1.8.4 2.7 1.4 1.9 2.6-.8 1.3-3.3 1.1-4.2.3M19 8.3v8.7"/>'
		);
		if(!isset($icons[$name])) return "";
		// Monetary cards use the same banknote drawing and proportions as Checkout Cash.
		$view_box = $name==="revenue" ? "0 0 38 25" : ($name==="tax" ? "0 0 36 24" : "0 0 24 24");
		$stroke_width = $name==="revenue" ? "1.7" : "1.8";
		return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="'.$view_box.'" fill="none" stroke="currentColor" stroke-width="'.$stroke_width.'" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'.$icons[$name].'</svg>';
	}
}

// Render the shared administrator sidebar and topbar without duplicating the
// same navigation markup across every protected admin page.
if(!function_exists("easyorder_admin_shell_start"))
{
	function easyorder_admin_shell_start($active_page="")
	{
		$identity = easyorder_admin_require_login();
		$admin_name = $identity["staff_name"];
		$admin_role = $identity["staff_role"];

		$navigation = array(
			array("page"=>"admin_dashboard.php","label"=>"Dashboard","icon"=>"dashboard"),
			array("page"=>"admin_order.php","label"=>"Orders","icon"=>"orders"),
			array("page"=>"admin_product.php","label"=>"Products","icon"=>"products"),
			array("page"=>"admin_category.php","label"=>"Categories","icon"=>"categories"),
			array("page"=>"admin_customer.php","label"=>"Customers","icon"=>"customers"),
			array("page"=>"admin_reward.php","label"=>"Rewards","icon"=>"rewards"),
			array("page"=>"admin_report.php","label"=>"Reports","icon"=>"reports"),
			array("page"=>"admin_profile.php","label"=>"Profile","icon"=>"profile"),
		);
		if(easyorder_admin_can("staff"))
		{
			array_splice($navigation,5,0,array(array("page"=>"admin_staff.php","label"=>"Staff","icon"=>"staff")));
		}
		$display_admin_role = $admin_role;
		$menu_permissions = array("admin_dashboard.php"=>"dashboard","admin_order.php"=>"orders","admin_product.php"=>"products","admin_category.php"=>"categories","admin_customer.php"=>"customers","admin_staff.php"=>"staff","admin_reward.php"=>"rewards","admin_report.php"=>"reports","admin_profile.php"=>"profile");
		$navigation = array_values(array_filter($navigation,function($item) use ($menu_permissions)
		{
			return easyorder_admin_can($menu_permissions[$item["page"]]);
		}));

		if($active_page==="")
		{
			$active_page = basename($_SERVER["PHP_SELF"] ?? "");
		}
		?>
		<!-- Shared desktop administrator shell. -->
		<div class="admin-app-shell">
			<aside class="admin-sidebar" aria-label="Administrator navigation">
				<a class="admin-brand" href="admin_dashboard.php" aria-label="EasyOrder administrator dashboard">
					<img src="image/logo.jpg" width="52" height="52" alt="EasyOrder logo">
					<span><strong>EasyOrder</strong><small>Admin Portal</small></span>
				</a>

				<nav class="admin-navigation">
					<p class="admin-navigation-label">MANAGEMENT</p>
					<?php foreach($navigation as $item): ?>
						<?php $is_active = $active_page===$item["page"] || ($item["page"]==="admin_profile.php" && $active_page==="admin_change_password.php"); ?>
						<a href="<?php echo htmlspecialchars($item["page"],ENT_QUOTES,"UTF-8"); ?>" class="<?php echo $is_active ? "active" : ""; ?>"<?php echo $is_active ? ' aria-current="page"' : ""; ?>>
							<span class="admin-nav-icon" aria-hidden="true"><?php echo easyorder_admin_icon($item["icon"]); ?></span>
							<?php echo htmlspecialchars($item["label"],ENT_QUOTES,"UTF-8"); ?>
						</a>
					<?php endforeach; ?>
				</nav>

			</aside>

			<div class="admin-workspace">
				<header class="admin-topbar">
					<div class="admin-topbar-context">
						<strong><?php echo date("l, d F Y"); ?></strong>
					</div>
					<div class="admin-account-summary">
						<span class="admin-avatar" aria-hidden="true"><svg viewBox="0 0 24 24" fill="currentColor" focusable="false"><circle cx="12" cy="8" r="4"/><path d="M3 24v-2a9 9 0 0 1 18 0v2Z"/></svg></span>
						<a class="admin-account-copy" href="admin_profile.php" aria-label="Open administrator profile">
							<strong><?php echo htmlspecialchars($admin_name,ENT_QUOTES,"UTF-8"); ?></strong>
							<small><?php echo htmlspecialchars($display_admin_role,ENT_QUOTES,"UTF-8"); ?></small>
						</a>
						<a class="admin-logout-link" href="logout.php?from=admin" onclick="return confirm('Are you sure you want to logout?')">Logout</a>
					</div>
				</header>

				<main id="main" class="admin-main">
		<?php
	}
}

// Close the common content area and keep the admin footer inside the workspace.
if(!function_exists("easyorder_admin_shell_end"))
{
	function easyorder_admin_shell_end()
	{
		?>
				</main>
				<footer class="admin-footer">
					<p>Copyright &copy; 2026 EasyOrder Website. All Rights Reserved.</p>
				</footer>
			</div>
		</div>
		<?php
	}
}



// One accessible order editor is shared by Products, Categories and Rewards.
function easyorder_admin_reorder_dialog($resource,$rows,$csrf)
{
	$s = catalog_order_settings($resource);
	$title = "catalog-order-title-".$resource;
	$help_id = "catalog-order-keyboard-help-".$resource;
	?>
	<dialog class="admin-catalog-order-dialog" data-catalog-order-dialog="<?php echo catalog_h($resource); ?>" aria-labelledby="<?php echo catalog_h($title); ?>">
	<form method="post" action="<?php echo catalog_h(catalog_order_return_location($resource,$_GET)); ?>" data-catalog-order-form>
	<input type="hidden" name="action" value="save_catalog_order">
	<input type="hidden" name="csrf_token" value="<?php echo catalog_h($csrf); ?>">
	<input type="hidden" name="order_version" value="<?php echo catalog_display_order_version($resource,$rows); ?>">
	<div class="admin-catalog-order-header">
	<h2 id="<?php echo catalog_h($title); ?>">Reorder <?php echo catalog_h($s["plural"]); ?></h2>
	<button type="button" class="admin-catalog-order-close" data-catalog-order-close aria-label="Close Reorder <?php echo catalog_h($s["plural"]); ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button>
	<p>Drag and drop to rearrange <?php echo strtolower($s["label"]); ?> order.</p>
	<p id="<?php echo catalog_h($help_id); ?>" class="admin-catalog-order-announcement">Focus a drag handle and use the arrow keys to move a <?php echo strtolower($s["label"]); ?>. Home and End move it to the first and last positions.</p>
	</div>
	<ol class="admin-catalog-order-list admin-catalog-order-grid" data-catalog-order-list>
	<?php foreach($rows as $index=>$row): ?>
	<li class="admin-catalog-order-card" data-catalog-order-item data-item-name="<?php echo catalog_h($row[$s["name"]]); ?>">
	<div class="admin-catalog-order-card-top">
	<span class="admin-catalog-order-position" data-order-position><?php echo $index+1; ?></span>
	<button type="button" class="admin-catalog-order-handle" data-catalog-order-handle draggable="false" aria-describedby="<?php echo catalog_h($help_id); ?>" aria-label="Move <?php echo catalog_h($row[$s["name"]]); ?>"><svg viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><circle cx="4" cy="4" r="1"/><circle cx="8" cy="4" r="1"/><circle cx="12" cy="4" r="1"/><circle cx="4" cy="8" r="1"/><circle cx="8" cy="8" r="1"/><circle cx="12" cy="8" r="1"/><circle cx="4" cy="12" r="1"/><circle cx="8" cy="12" r="1"/><circle cx="12" cy="12" r="1"/></svg></button>
	</div>
	<?php $photo_path = catalog_local_image_path($row[$s["image"]] ?? ""); ?>
	<div class="admin-catalog-order-photo"><img src="<?php echo catalog_h($photo_path!==null && is_file(__DIR__."/".$photo_path) ? catalog_product_image($photo_path) : catalog_image_placeholder()); ?>" alt="" draggable="false"></div>
	<div class="admin-catalog-order-caption"><strong><?php echo catalog_h($row[$s["name"]]); ?></strong><?php if($row[$s["status"]]!=="Active"): ?><small><?php echo catalog_h($row[$s["status"]]); ?></small><?php endif; ?></div>
	<input type="hidden" name="catalog_order[]" value="<?php echo catalog_h($row[$s["id"]]); ?>">
	</li>
	<?php endforeach; ?>
	</ol>
	<p class="admin-catalog-order-announcement" role="status" data-order-announcement></p>
	<div class="admin-catalog-order-actions">
	<button type="button" class="admin-secondary-link" data-catalog-order-close>Cancel</button>
	<button type="submit" class="admin-primary-link">Save Order</button>
	</div>
	</form>
	</dialog>
	<?php
}
