import { useState, Button, TextControl, Flex, FlexItem, __ } from '../wp';

export default function Greeter() {
  const [name, setName] = useState('');
  const [greeting, setGreeting] = useState('');

  return (
    <div className="my-plugin__greeter">
      <TextControl
        label={__('Nama kamu', 'my-plugin')}
        value={name}
        onChange={setName}
      />
      <Flex justify="flex-start">
        <FlexItem>
          <Button
            variant="primary"
            disabled={!name}
            onClick={() => setGreeting(`Halo, ${name}!`)}
          >
            {__('Sapa', 'my-plugin')}
          </Button>
        </FlexItem>
      </Flex>
      {greeting && <p>{greeting}</p>}
    </div>
  );
}
