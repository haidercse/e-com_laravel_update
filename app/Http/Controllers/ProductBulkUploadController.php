<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\Category;
use App\Models\SubCategory;
use App\Models\SubSubCategory;
use App\Models\Brand;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use App\Models\ProductsImport;
use App\Models\ProductsExport;
use PDF;
use Excel;
use Illuminate\Support\Str;

class ProductBulkUploadController extends Controller
{
    public function index()
    {
        if (Auth::user()->user_type == 'seller') {
            return view('frontend.user.seller.product_bulk_upload.index');
        }
        elseif (Auth::user()->user_type == 'admin' || Auth::user()->user_type == 'staff') {
            return view('backend.product.bulk_upload.index');
        }
        abort(403);
    }

    public function export(){
        // Exports every product in the store, so it is an admin tool.
        $this->authorizeAdmin();
        return Excel::download(new ProductsExport, 'products.xlsx');
    }

    public function pdf_download_category()
    {
        $this->authorizeSellerOrAdmin();
        $categories = Category::all();

        return PDF::loadView('backend.downloads.category',[
            'categories' => $categories,
        ])->download('category.pdf');
    }

    public function pdf_download_brand()
    {
        $this->authorizeSellerOrAdmin();
        $brands = Brand::all();

        return PDF::loadView('backend.downloads.brand',[
            'brands' => $brands,
        ])->download('brands.pdf');
    }

    // Lists every seller with their email, so it is admin only.
    public function pdf_download_seller()
    {
        $this->authorizeAdmin();
        $users = User::where('user_type','seller')->get();

        return PDF::loadView('backend.downloads.user',[
            'users' => $users,
        ])->download('user.pdf');

    }

    public function bulk_upload(Request $request)
    {
        $this->authorizeSellerOrAdmin();
        if($request->hasFile('bulk_file')){
            $import = new ProductsImport;
            Excel::import($import, request()->file('bulk_file'));
        }
        
        return back();
    }

}
