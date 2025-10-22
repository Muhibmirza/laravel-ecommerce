<?php

use App\Models\Message;
use App\Models\Category;
use App\Models\PostTag;
use App\Models\PostCategory;
use App\Models\Order;
use App\Models\Wishlist;
use App\Models\Shipping;
use App\Models\Cart;
use Illuminate\Support\Facades\Auth;

class Helper
{
    public static function messageList()
    {
        return Message::whereNull('read_at')->orderBy('created_at', 'desc')->get();
    }

    public static function getAllCategory()
    {
        $category = new Category();
        return $category->getAllParentWithChild();
    }

    public static function getHeaderCategory()
    {
        $menu = (new Category())->getAllParentWithChild();

        if ($menu) {
            ?>
            <li>
                <a href="javascript:void(0);">Category<i class="ti-angle-down"></i></a>
                <ul class="dropdown border-0 shadow">
                    <?php foreach ($menu as $cat_info): ?>
                        <?php if ($cat_info->child_cat->count() > 0): ?>
                            <li><a href="<?php echo route('product-cat', $cat_info->slug); ?>"><?php echo $cat_info->title; ?></a>
                                <ul class="dropdown sub-dropdown border-0 shadow">
                                    <?php foreach ($cat_info->child_cat as $sub_menu): ?>
                                        <li><a href="<?php echo route('product-sub-cat', [$cat_info->slug, $sub_menu->slug]); ?>"><?php echo $sub_menu->title; ?></a></li>
                                    <?php endforeach; ?>
                                </ul>
                            </li>
                        <?php else: ?>
                            <li><a href="<?php echo route('product-cat', $cat_info->slug); ?>"><?php echo $cat_info->title; ?></a></li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </ul>
            </li>
            <?php
        }
    }

    public static function productCategoryList($option = 'all')
    {
        if ($option == 'all') {
            return Category::orderBy('id', 'DESC')->get();
        }
        return Category::has('products')->orderBy('id', 'DESC')->get();
    }

    public static function postTagList($option = 'all')
    {
        if ($option == 'all') {
            return PostTag::orderBy('id', 'DESC')->get();
        }
        return PostTag::has('posts')->orderBy('id', 'DESC')->get();
    }

    public static function postCategoryList($option = 'all')
    {
        if ($option == 'all') {
            return PostCategory::orderBy('id', 'DESC')->get();
        }
        return PostCategory::has('posts')->orderBy('id', 'DESC')->get();
    }

    public static function cartCount($user_id = '')
    {
        if (Auth::check()) {
            $user_id = $user_id ?: auth()->id();
            return Cart::where('user_id', $user_id)->whereNull('order_id')->sum('quantity');
        }
        return 0;
    }

    public static function getAllProductFromCart($user_id = '')
    {
        if (Auth::check()) {
            $user_id = $user_id ?: auth()->id();
            return Cart::with('product')->where('user_id', $user_id)->whereNull('order_id')->get();
        }
        return collect(); // return empty collection instead of 0
    }

    public static function totalCartPrice($user_id = '')
    {
        if (Auth::check()) {
            $user_id = $user_id ?: auth()->id();
            return Cart::where('user_id', $user_id)->whereNull('order_id')->sum('price');
        }
        return 0;
    }

    public static function wishlistCount($user_id = '')
    {
        if (Auth::check()) {
            $user_id = $user_id ?: auth()->id();
            return Wishlist::where('user_id', $user_id)->whereNull('cart_id')->sum('quantity');
        }
        return 0;
    }

    public static function getAllProductFromWishlist($user_id = '')
    {
        if (Auth::check()) {
            $user_id = $user_id ?: auth()->id();
            return Wishlist::with('product')->where('user_id', $user_id)->whereNull('cart_id')->get();
        }
        return collect();
    }

    public static function totalWishlistPrice($user_id = '')
    {
        if (Auth::check()) {
            $user_id = $user_id ?: auth()->id();
            return Wishlist::where('user_id', $user_id)->whereNull('cart_id')->sum('price');
        }
        return 0;
    }

    public static function orderPrice($order_id, $user_id = '')
    {
        $order = Order::with('cart_info')->find($order_id);

        if ($order && $order->cart_info) {
            return $order->cart_info->sum('price');
        }

        return 0;
    }

    public static function grandPrice($order_id, $user_id = '')
    {
        $order = Order::with('shipping')->find($order_id);

        if ($order) {
            $shipping_price = (float) ($order->shipping->price ?? 0);
            $order_price = self::orderPrice($order_id, $user_id);
            return number_format((float) ($order_price + $shipping_price), 2, '.', '');
        }

        return 0;
    }

    public static function earningPerMonth()
    {
        $orders = Order::where('status', 'delivered')->with('cart_info')->get();
        $price = 0;
        foreach ($orders as $order) {
            $price += $order->cart_info->sum('price');
        }
        return number_format((float) $price, 2, '.', '');
    }

    public static function shipping()
    {
        return Shipping::orderBy('id', 'DESC')->get();
    }
}
