<?php

namespace App\Http\Controllers;


use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use App\Models\Product;

class CartController extends Controller
{
    private function cartData()
    {
        $raw = Cookie::get('shopping_cart');
        $cart = is_string($raw) ? json_decode($raw, true) : null;
        return is_array($cart) ? array_values(array_filter($cart, function ($item) {
            return is_array($item) && isset($item['item_id'], $item['item_quantity']);
        })) : [];
    }

    private function saveCart(array $cart)
    {
        Cookie::queue(Cookie::make('shopping_cart', json_encode(array_values($cart)), 60));
    }

    public function index()
    {
        $cart_data = $this->cartData();
        return view('frontEnd.cart.cart')->with('cart_data',$cart_data);
    }


    public function addtocart(Request $request) {
        $data = $request->validate(['product_id' => 'required|integer|min:1', 'quantity' => 'required|integer|min:1|max:99']);
        $product = Product::where('status', 1)->find($data['product_id']);
        if (!$product) return response()->json(['status' => 'Product is unavailable'], 404);
        if ((int) $data['quantity'] > (int) $product->qty) return response()->json(['status' => 'Requested quantity is unavailable'], 422);

        $cart = $this->cartData();
        foreach ($cart as &$item) {
            if ((int) $item['item_id'] === (int) $product->id) {
                $item['item_quantity'] = $data['quantity'];
                $item['item_price'] = $product->spl_price;
                $this->saveCart($cart);
                return response()->json(['status' => '"' . $product->name . '" Already Added to Cart']);
            }
        }
        unset($item);
        if (count($cart) >= 20) return response()->json(['status' => 'Cart item limit reached'], 422);
        $cart[] = [
            'item_id' => $product->id, 'item_name' => $product->name,
            'item_quantity' => $data['quantity'], 'item_price' => $product->spl_price,
            'item_image' => $product->image, 'item_brand' => $product->getBrandName(),
            'item_category' => $product->getCategoryName(),
        ];
        $this->saveCart($cart);
        return response()->json(['status' => '"' . $product->name . '" Added to Cart']);
    }


    public function cartloadbyajax()
    {
        return response()->json(['totalcart' => count($this->cartData())]);
    }



    public function updatetocart(Request $request)
    {
        $data = $request->validate(['product_id' => 'required|integer|min:1', 'quantity' => 'required|integer|min:1|max:99']);
        $cart = $this->cartData();
        foreach ($cart as &$item) {
            if ((int) $item['item_id'] === (int) $data['product_id']) {
                $product = Product::where('status', 1)->find($item['item_id']);
                if (!$product) return response()->json(['status' => 'Product is unavailable'], 404);
                if ((int) $data['quantity'] > (int) $product->qty) return response()->json(['status' => 'Requested quantity is unavailable'], 422);
                $item['item_quantity'] = $data['quantity'];
                $item['item_price'] = $product->spl_price;
                $this->saveCart($cart);
                return response()->json(['status' => '"' . $item['item_name'] . '" Quantity Updated', 'gtprice' => number_format($product->spl_price * $data['quantity'])]);
            }
        }
        return response()->json(['status' => 'Item not found in cart'], 404);
    }


    public function deletefromcart(Request $request)
    {
        $data = $request->validate(['product_id' => 'required|integer|min:1']);
        $cart = $this->cartData();
        $updated = array_values(array_filter($cart, function ($item) use ($data) { return (int) $item['item_id'] !== (int) $data['product_id']; }));
        if (count($updated) === count($cart)) return response()->json(['status' => 'Item not found in cart'], 404);
        $this->saveCart($updated);
        return response()->json(['status' => 'Item Removed from Cart']);
    }

    public function clearcart()
    {
        Cookie::queue(Cookie::forget('shopping_cart'));
        return response()->json(['status'=>'Your Cart is Cleared']);
    }
}

