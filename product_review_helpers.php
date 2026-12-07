<?php

require_once(__DIR__."/product_catalog_helpers.php");

function product_reviews_menu_url($menu,$category,$search,$product_id="",$page=1)
{
	$query = array_filter(array("category"=>$category,"search"=>$search),static fn($value) => $value!=="");
	if($product_id!=="") $query["reviews"] = $product_id;
	if($page>1) $query["review_page"] = $page;
	$anchor = $product_id!=="" ? "product-reviews" : ($menu==="category.php" ? "customer-menu-products" : "guest-menu-products");
	return $menu.($query ? "?".http_build_query($query,"","&",PHP_QUERY_RFC3986) : "")."#".$anchor;
}

function product_reviews_submit($connect,$customer_id,$product)
{
	$token = $_POST["review_token"] ?? null;
	$saved_token = $_SESSION["product_review_token"] ?? null;
	$rating = $_POST["review_rating"] ?? null;
	$comment = $_POST["review_comment"] ?? null;
	$comment = is_string($comment) ? trim($comment) : "";
	$rating = is_string($rating) && preg_match('/\A[1-5]\z/',$rating) ? (int)$rating : 0;
	$feedback = array("product"=>$product,"rating"=>$rating,"comment"=>"","error"=>"");

	if(!is_string($token) || !is_string($saved_token) || !hash_equals($saved_token,$token))
	{
		$feedback["error"] = "This form has expired. Please try again.";
		return $feedback;
	}
	if(!preg_match('/\A.{1,500}\z/us',$comment) || !preg_match('/\S/u',$comment))
	{
		$feedback["error"] = "Enter a comment of 1 to 500 characters.";
		return $feedback;
	}
	$feedback["comment"] = $comment;
	if(!$rating)
	{
		$feedback["error"] = "Choose a rating from 1 to 5 stars.";
		return $feedback;
	}

	try
	{
		$stmt = $connect->prepare("INSERT INTO product_review
			(review_customer,review_product,review_rating,review_comment)
			SELECT c.customer_id,p.product_id,?,?
			FROM customer c JOIN product p ON p.product_id=?
			JOIN category k ON k.category_name=p.product_category
			WHERE c.customer_id=? AND c.customer_isDelete=0 AND k.category_status='Active'
			AND p.product_status IN ('Active','Out of Stock')");
		try
		{
			$stmt->bind_param("issi",$rating,$comment,$product,$customer_id);
			$stmt->execute();
			$feedback["error"] = $stmt->affected_rows===1 ? "" : "This item is no longer available for review.";
		}
		finally
		{
			$stmt->close();
		}
	}
	catch(mysqli_sql_exception $error)
	{
		if($error->getCode()===1062)
		{
			$feedback["error"] = "You have already reviewed this item.";
		}
		else
		{
			error_log("EasyOrder could not save a product review (database error ".(int)$error->getCode().").");
			$feedback["error"] = "Your review could not be saved. Please try again later.";
		}
	}
	return $feedback;
}

function product_reviews_menu_data($connect,$products,$customer_id=null)
{
	$data = array("available"=>true,"summaries"=>array(),"selected"=>null,"entries"=>array(),"already_reviewed"=>false,"page"=>1,"pages"=>1);
	if(!$products) return $data;
	$by_id = array_column($products,null,"product_id");
	$selected_id = $_GET["reviews"] ?? "";
	$data["selected"] = is_string($selected_id) ? ($by_id[$selected_id] ?? null) : null;
	$ids = array_map("strval",array_keys($by_id));

	try
	{
		$placeholders = implode(",",array_fill(0,count($ids),"?"));
		$stmt = $connect->prepare("SELECT review_product,COUNT(*) AS review_count,AVG(review_rating) AS average_rating,
			MAX(CASE WHEN review_customer=? THEN 1 ELSE 0 END) AS reviewed_by_customer
			FROM product_review WHERE review_product IN ($placeholders) GROUP BY review_product");
		$stmt->execute(array_merge(array($customer_id ?? 0),$ids));
		$data["summaries"] = array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC),null,"review_product");
		$stmt->close();

		if($data["selected"])
		{
			$product_id = $data["selected"]["product_id"];
			$count = (int)($data["summaries"][$product_id]["review_count"] ?? 0);
			$data["already_reviewed"] = (bool)($data["summaries"][$product_id]["reviewed_by_customer"] ?? false);
			$per_page = 10;
			$data["pages"] = max(1,(int)ceil($count/$per_page));
			$requested = filter_var($_GET["review_page"] ?? 1,FILTER_VALIDATE_INT);
			$data["page"] = min($data["pages"],max(1,(int)$requested));
			$offset = ($data["page"]-1)*$per_page;

			$stmt = $connect->prepare("SELECT review_rating,review_comment,review_created_at
				FROM product_review WHERE review_product=? ORDER BY review_created_at DESC,review_id DESC LIMIT ? OFFSET ?");
			$stmt->bind_param("sii",$product_id,$per_page,$offset);
			$stmt->execute();
			$data["entries"] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
			$stmt->close();

		}
	}
	catch(mysqli_sql_exception $error)
	{
		if($error->getCode()!==1146) error_log("EasyOrder could not load product reviews (database error ".(int)$error->getCode().").");
		$data["available"] = false;
	}
	return $data;
}

function product_reviews_card_link($data,$product,$menu,$category,$search)
{
	if(!$data["available"]) return;
	$summary = $data["summaries"][$product["product_id"]] ?? null;
	$count = (int)($summary["review_count"] ?? 0);
	$label = $count>0 ? number_format((float)$summary["average_rating"],1)."/5 · ".$count." ".($count===1 ? "review" : "reviews") : "No reviews yet";
	$action = $menu==="category.php" && empty($summary["reviewed_by_customer"]) ? "Review" : "View reviews";
	?>
	<a class="eo-review-link" data-review-open="<?php echo catalog_h($product["product_id"]); ?>" href="<?php echo catalog_h(product_reviews_menu_url($menu,$category,$search,$product["product_id"])); ?>">
		<span class="eo-review-summary"><span class="eo-review-star" aria-hidden="true"><?php echo $count>0 ? "&#9733;" : "&#9734;"; ?></span> <?php echo catalog_h($label); ?></span>
		<span class="eo-review-action"><?php echo $action; ?><span class="eo-review-sr-only"> for <?php echo catalog_h($product["product_name"]); ?></span> <span aria-hidden="true">›</span></span>
	</a>
	<?php
}

function product_reviews_panel($data,$menu,$category,$search,$token=null,$feedback=null)
{
	if(!$data["selected"]) return;
	$product_id = $data["selected"]["product_id"];
	$focus_url = product_reviews_menu_url($menu,$category,$search,$product_id);
	if(($feedback["product"] ?? "")!==$product_id) $feedback = null;
	?>
	<dialog id="product-reviews" class="eo-review-panel" data-review-product="<?php echo catalog_h($product_id); ?>" aria-labelledby="product-reviews-title" open>
		<header class="eo-review-header">
			<h2 id="product-reviews-title" tabindex="-1"><?php echo catalog_h($data["selected"]["product_name"]); ?> reviews</h2>
			<a class="eo-review-close" data-review-close href="<?php echo catalog_h(product_reviews_menu_url($menu,$category,$search)); ?>" aria-label="Close reviews">&times;</a>
		</header>
		<div class="eo-review-body">
		<?php if(!$data["available"]) { ?>
			<p role="status">Reviews are temporarily unavailable.</p>
		<?php } else { ?>
			<?php if($feedback) { ?>
				<p class="eo-review-feedback" role="<?php echo $feedback["error"]!=="" ? "alert" : "status"; ?>"><?php echo catalog_h($feedback["error"] ?: "Your review has been posted."); ?></p>
			<?php } ?>
			<?php if($token!==null && !$data["already_reviewed"]) { ?>
				<form class="eo-review-form" method="post" action="<?php echo catalog_h($focus_url); ?>">
					<input type="hidden" name="review_token" value="<?php echo catalog_h($token); ?>">
					<fieldset>
						<legend>Your rating</legend>
						<div class="eo-review-ratings">
							<?php for($rating=1;$rating<=5;$rating++) { ?>
								<label><input type="radio" name="review_rating" value="<?php echo $rating; ?>" required<?php echo ($feedback["rating"] ?? 0)===$rating ? " checked" : ""; ?>>
									<?php echo $rating; ?> <?php echo $rating===1 ? "star" : "stars"; ?></label>
							<?php } ?>
						</div>
					</fieldset>
					<label for="review-comment">Your comment</label>
					<textarea id="review-comment" name="review_comment" rows="3" maxlength="500" required><?php echo catalog_h($feedback["comment"] ?? ""); ?></textarea>
					<button class="btn-small" name="submit_product_review" value="1" type="submit">Post review</button>
				</form>
			<?php } elseif($token===null) { ?>
				<p><a href="<?php echo catalog_h(product_reviews_menu_url("category.php",$category,$search,$product_id)); ?>">Sign in to review this item</a></p>
			<?php } elseif(!$feedback) { ?>
				<p>You have already reviewed this item.</p>
			<?php } ?>
			<?php if(!$data["entries"]) { ?>
				<p class="eo-review-empty">No reviews yet.</p>
			<?php } else { ?>
				<ul class="eo-review-list">
					<?php foreach($data["entries"] as $entry) { ?>
						<li>
							<div class="eo-review-entry-meta">
								<strong><?php echo (int)$entry["review_rating"]; ?>/5 stars</strong>
								<time datetime="<?php echo catalog_h(str_replace(" ","T",$entry["review_created_at"])); ?>"><?php echo date("j M Y",strtotime($entry["review_created_at"])); ?></time>
							</div>
							<p><?php echo catalog_h($entry["review_comment"]); ?></p>
						</li>
					<?php } ?>
				</ul>
				<?php if($data["pages"]>1) { ?>
					<nav class="eo-review-pagination" aria-label="Review pages">
						<?php if($data["page"]>1) { ?><a data-review-page href="<?php echo catalog_h(product_reviews_menu_url($menu,$category,$search,$product_id,$data["page"]-1)); ?>">Previous</a><?php } ?>
						<span>Page <?php echo $data["page"]; ?> of <?php echo $data["pages"]; ?></span>
						<?php if($data["page"]<$data["pages"]) { ?><a data-review-page href="<?php echo catalog_h(product_reviews_menu_url($menu,$category,$search,$product_id,$data["page"]+1)); ?>">Next</a><?php } ?>
					</nav>
				<?php } ?>
			<?php } ?>
		<?php } ?>
		</div>
	</dialog>
	<?php
}
