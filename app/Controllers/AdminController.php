<?php

namespace App\Controllers;

use App\Models\NewsModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class AdminController extends BaseController
{
    // Display admin dashboard
    public function index()
    {
        return view('admin/dashboard');
    }

    // Display all news articles
    public function news()
    {
        $newsModel = new NewsModel();

        $data['news'] = $newsModel
            ->orderBy('created_at', 'DESC')
            ->findAll();

        return view('admin/news/index', $data);
    }

    // Display Add News form
    public function create()
    {
        return view('admin/news/create');
    }

    // Save new news article
    public function store()
    {
        $rules = [
            'title' => 'required|min_length[3]|max_length[255]',
            'description' => 'required',
            'content' => 'required',
            'category' => 'required|max_length[100]',
            'status' => 'required|in_list[draft,published]'
        ];

        if (!$this->validate($rules)) {
            return view('admin/news/create', [
                'validation' => $this->validator
            ]);
        }

        $imageName = null;
        $image = $this->request->getFile('image');

        // Upload image if provided
        if ($image && $image->getError() !== UPLOAD_ERR_NO_FILE) {

            if (!$image->isValid() || $image->hasMoved()) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Image upload failed.');
            }

            $allowedTypes = [
                'image/jpeg',
                'image/png',
                'image/webp'
            ];

            if (!in_array($image->getMimeType(), $allowedTypes)) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Only JPG, PNG and WEBP images are allowed.');
            }

            if ($image->getSizeByUnit('mb') > 2) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Image size must not exceed 2 MB.');
            }

            $imageName = $image->getRandomName();

            $image->move(FCPATH . 'uploads/news', $imageName);
        }

        $newsModel = new NewsModel();

        $newsModel->insert([
            'title' => $this->request->getPost('title'),
            'description' => $this->request->getPost('description'),
            'content' => $this->request->getPost('content'),
            'category' => $this->request->getPost('category'),
            'image' => $imageName,
            'status' => $this->request->getPost('status')
        ]);

        return redirect()->to('/admin/news')
            ->with('success', 'News article added successfully.');
    }

    // Display Edit News form
    public function edit($id)
    {
        $newsModel = new NewsModel();

        $article = $newsModel->find($id);

        if (!$article) {
            throw PageNotFoundException::forPageNotFound(
                'News article not found.'
            );
        }

        return view('admin/news/edit', [
            'article' => $article
        ]);
    }

    // Update existing news article
    public function update($id)
    {
        $newsModel = new NewsModel();

        $article = $newsModel->find($id);

        if (!$article) {
            throw PageNotFoundException::forPageNotFound(
                'News article not found.'
            );
        }

        $rules = [
            'title' => 'required|min_length[3]|max_length[255]',
            'description' => 'required',
            'content' => 'required',
            'category' => 'required|max_length[100]',
            'status' => 'required|in_list[draft,published]'
        ];

        if (!$this->validate($rules)) {
            return view('admin/news/edit', [
                'article' => $article,
                'validation' => $this->validator
            ]);
        }

        // Keep the existing image
        $imageName = $article['image'];

        $image = $this->request->getFile('image');

        // Process replacement image
        if ($image && $image->getError() !== UPLOAD_ERR_NO_FILE) {

            if (!$image->isValid() || $image->hasMoved()) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Image upload failed.');
            }

            $allowedTypes = [
                'image/jpeg',
                'image/png',
                'image/webp'
            ];

            if (!in_array($image->getMimeType(), $allowedTypes)) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Only JPG, PNG and WEBP images are allowed.');
            }

            if ($image->getSizeByUnit('mb') > 2) {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Image size must not exceed 2 MB.');
            }

            $imageName = $image->getRandomName();

            $image->move(FCPATH . 'uploads/news', $imageName);

            // Delete old image after successful replacement
            if (!empty($article['image'])) {

                $oldImagePath = FCPATH . 'uploads/news/' . $article['image'];

                if (is_file($oldImagePath)) {
                    unlink($oldImagePath);
                }
            }
        }

        $newsModel->update($id, [
            'title' => $this->request->getPost('title'),
            'description' => $this->request->getPost('description'),
            'content' => $this->request->getPost('content'),
            'category' => $this->request->getPost('category'),
            'image' => $imageName,
            'status' => $this->request->getPost('status')
        ]);

        return redirect()->to('/admin/news')
            ->with('success', 'News article updated successfully.');
    }

    // Delete news article
    public function delete($id)
    {
        $newsModel = new NewsModel();

        $article = $newsModel->find($id);

        if (!$article) {
            throw PageNotFoundException::forPageNotFound(
                'News article not found.'
            );
        }

        // Delete associated image
        if (!empty($article['image'])) {

            $imagePath = FCPATH . 'uploads/news/' . $article['image'];

            if (is_file($imagePath)) {
                unlink($imagePath);
            }
        }

        $newsModel->delete($id);

        return redirect()->to('/admin/news')
            ->with('success', 'News article deleted successfully.');
    }
}
