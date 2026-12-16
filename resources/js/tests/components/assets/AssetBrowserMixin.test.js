import { mount } from '@vue/test-utils';
import { expect, test, vi } from 'vitest';
import { h } from 'vue';
import AssetBrowserMixin from '@/components/assets/Browser/AssetBrowserMixin';

const moveAsset = { handle: 'move_asset', context: { container: 'assets' } };
const moveFolder = { handle: 'move_asset_folder', context: { container: 'assets' } };

const asset = (path, { movable = true } = {}) => ({
    id: `assets::${path}`,
    path,
    actions: movable ? [moveAsset] : [],
});

const folder = (path, { movable = true } = {}) => ({
    path,
    actions: movable ? [moveFolder] : [],
});

function browser(props = {}) {
    return mount(
        {
            mixins: [AssetBrowserMixin],
            props: { assets: Array },
            render: () => h('div'),
        },
        {
            props: {
                actionUrl: '/asset-actions',
                folderActionUrl: '/folder-actions',
                assets: [],
                folders: [],
                ...props,
            },
        },
    );
}

function folderDragEvent(type, types) {
    const event = new Event(type, { cancelable: true });
    Object.defineProperty(event, 'dataTransfer', { value: { types } });
    return event;
}

test('files dropped on a folder are uploaded into it instead of moving anything', () => {
    const wrapper = browser({ assets: [asset('a.jpg')], canUpload: true });
    wrapper.vm.draggingAsset = 'assets::a.jpg';
    const over = folderDragEvent('dragover', ['Files']);
    const drop = folderDragEvent('drop', ['Files']);

    wrapper.vm.folderDragOver(over, { path: 'photos' });
    wrapper.vm.folderDrop(drop, { path: 'photos' });

    expect(over.defaultPrevented).toBe(true);
    expect(wrapper.emitted('upload-to-folder')).toEqual([[drop, 'photos']]);
    expect(wrapper.emitted('move-items')).toBeUndefined();
});

test('files are not accepted on a folder without upload permission', () => {
    const wrapper = browser({ canUpload: false });
    const over = folderDragEvent('dragover', ['Files']);

    wrapper.vm.folderDragOver(over, { path: 'photos' });
    wrapper.vm.folderDrop(folderDragEvent('drop', ['Files']), { path: 'photos' });

    expect(over.defaultPrevented).toBe(false);
    expect(wrapper.vm.dragOverFolder).toBe(null);
    expect(wrapper.emitted('upload-to-folder')).toBeUndefined();
});

test('assets dropped on a folder are moved, not uploaded', () => {
    const wrapper = browser({ assets: [asset('a.jpg')], canUpload: true });
    wrapper.vm.draggingAsset = 'assets::a.jpg';

    wrapper.vm.folderDrop(folderDragEvent('drop', ['text/plain']), { path: 'photos' });

    expect(wrapper.emitted('move-items')[0][0].items).toEqual(['assets::a.jpg']);
    expect(wrapper.emitted('upload-to-folder')).toBeUndefined();
});

test('dragging an unselected asset only moves that asset', () => {
    const wrapper = browser({
        assets: [asset('a.jpg'), asset('b.jpg')],
        selectedAssets: ['assets::b.jpg'],
    });

    wrapper.vm.draggingAsset = 'assets::a.jpg';
    wrapper.vm.handleFolderDrop({ path: 'photos' });

    expect(wrapper.emitted('move-items')).toEqual([
        [{ url: '/asset-actions', action: moveAsset, items: ['assets::a.jpg'], destination: 'photos' }],
    ]);
});

test('dragging a selected asset moves the rest of the movable selection with it', () => {
    const wrapper = browser({
        assets: [asset('a.jpg'), asset('b.jpg'), asset('locked.jpg', { movable: false }), asset('unselected.jpg')],
        selectedAssets: ['assets::a.jpg', 'assets::b.jpg', 'assets::locked.jpg'],
    });

    wrapper.vm.draggingAsset = 'assets::a.jpg';

    expect(wrapper.vm.isDragging('assets::b.jpg')).toBe(true);
    expect(wrapper.vm.isDragging('assets::unselected.jpg')).toBe(false);

    wrapper.vm.handleFolderDrop({ path: 'photos' });

    expect(wrapper.emitted('move-items')[0][0].items).toEqual(['assets::a.jpg', 'assets::b.jpg']);
});

test('selected assets still moving from an earlier drop are left behind', () => {
    const wrapper = browser({
        assets: ['a.jpg', 'b.jpg', 'c.jpg', 'd.jpg', 'e.jpg'].map((path) => asset(path)),
        selectedAssets: ['assets::a.jpg', 'assets::b.jpg', 'assets::c.jpg', 'assets::d.jpg', 'assets::e.jpg'],
        moving: ['assets::a.jpg'],
        moved: ['assets::b.jpg'],
        removed: ['assets::c.jpg'],
    });

    wrapper.vm.draggingAsset = 'assets::e.jpg';

    expect(wrapper.vm.draggedAssetIds).toEqual(['assets::d.jpg', 'assets::e.jpg']);
});

test('a drag is not movable once the dragged asset has gone', () => {
    const wrapper = browser({ assets: [asset('a.jpg')] });

    wrapper.vm.draggingAsset = 'assets::gone.jpg';

    expect(wrapper.vm.draggingMovable).toBe(false);
});

test('dragging several assets shows a count badge that follows the cursor', () => {
    const wrapper = browser({
        assets: [asset('a.jpg'), asset('b.jpg'), asset('c.jpg')],
        selectedAssets: ['assets::a.jpg', 'assets::b.jpg', 'assets::c.jpg'],
    });
    const event = { clientX: 100, clientY: 50, dataTransfer: { setDragImage: vi.fn() } };

    wrapper.vm.assetDragStarted(event, asset('a.jpg'));

    const badge = document.body.lastElementChild;
    expect(badge.textContent).toBe('3');
    expect(badge.style.transform).toBe('translate(118px, 70px)');
    expect(event.dataTransfer.setDragImage).toHaveBeenCalled();

    document.dispatchEvent(new Event('dragend'));

    expect(badge.isConnected).toBe(false);
});

test('dragging a single asset keeps the native drag image', () => {
    const wrapper = browser({ assets: [asset('a.jpg'), asset('b.jpg')] });
    const event = { clientX: 0, clientY: 0, dataTransfer: { setDragImage: vi.fn() } };

    wrapper.vm.assetDragStarted(event, asset('a.jpg'));

    expect(wrapper.vm.draggingAsset).toBe('assets::a.jpg');
    expect(event.dataTransfer.setDragImage).not.toHaveBeenCalled();
});

test('assets that are already in the destination are skipped', () => {
    const wrapper = browser({
        assets: [asset('photos/a.jpg'), asset('b.jpg')],
        selectedAssets: ['assets::photos/a.jpg', 'assets::b.jpg'],
    });

    wrapper.vm.draggingAsset = 'assets::photos/a.jpg';
    wrapper.vm.handleFolderDrop({ path: 'photos' });

    expect(wrapper.emitted('move-items')[0][0].items).toEqual(['assets::b.jpg']);
});

test('nothing is moved when every dragged asset is already in the destination', () => {
    const wrapper = browser({ assets: [asset('a.jpg')] });

    wrapper.vm.draggingAsset = 'assets::a.jpg';
    wrapper.vm.handleFolderDrop({ path: '/' });

    expect(wrapper.emitted('move-items')).toBeUndefined();
});

test('an asset that cannot be moved is not dropped', () => {
    const wrapper = browser({ assets: [asset('a.jpg', { movable: false })] });

    wrapper.vm.draggingAsset = 'assets::a.jpg';
    wrapper.vm.handleFolderDrop({ path: 'photos' });

    expect(wrapper.emitted('move-items')).toBeUndefined();
});

test('dragging a folder moves it', () => {
    const wrapper = browser({ folders: [folder('photos'), folder('docs')] });

    wrapper.vm.draggingFolder = 'photos';
    wrapper.vm.handleFolderDrop({ path: 'docs' });

    expect(wrapper.emitted('move-items')).toEqual([
        [{ url: '/folder-actions', action: moveFolder, items: ['photos'], destination: 'docs' }],
    ]);
});

test('a folder is not moved into the folder it is already in', () => {
    const wrapper = browser({ folders: [folder('photos/2024')] });

    wrapper.vm.draggingFolder = 'photos/2024';
    wrapper.vm.handleFolderDrop({ path: 'photos' });

    expect(wrapper.emitted('move-items')).toBeUndefined();
});

test('a folder only accepts drags of other movable items', () => {
    const wrapper = browser({ folders: [folder('photos'), folder('docs')] });
    const dragOver = () => ({ preventDefault: vi.fn() });

    wrapper.vm.draggingFolder = 'photos';

    const ontoItself = dragOver();
    wrapper.vm.folderDragOver(ontoItself, folder('photos'));
    expect(ontoItself.preventDefault).not.toHaveBeenCalled();
    expect(wrapper.vm.dragOverFolder).toBeNull();

    const ontoAnother = dragOver();
    wrapper.vm.folderDragOver(ontoAnother, folder('docs'));
    expect(ontoAnother.preventDefault).toHaveBeenCalled();
    expect(wrapper.vm.dragOverFolder).toBe('docs');
});

test('dropping resets the drag state', () => {
    const wrapper = browser({ assets: [asset('a.jpg')], folders: [folder('photos')] });

    wrapper.vm.draggingAsset = 'assets::a.jpg';
    wrapper.vm.dragOverFolder = 'photos';
    wrapper.vm.handleFolderDrop({ path: 'photos' });

    expect(wrapper.vm.draggingAsset).toBeNull();
    expect(wrapper.vm.draggingFolder).toBeNull();
    expect(wrapper.vm.dragOverFolder).toBeNull();
});

test('removed folders are left out of the visible folders', () => {
    const wrapper = browser({ folders: [folder('photos'), folder('docs')], removed: ['photos'] });

    expect(wrapper.vm.visibleFolders.map((folder) => folder.path)).toEqual(['docs']);
});

test('the drop for a folder is found by its path', () => {
    const drop = { id: 1, path: 'photos', files: [], closing: false };
    const wrapper = browser({ drops: [drop] });

    expect(wrapper.vm.dropFor(folder('photos'))).toEqual(drop);
    expect(wrapper.vm.dropFor(folder('docs'))).toBeNull();
});
